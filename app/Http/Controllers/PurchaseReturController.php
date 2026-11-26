<?php

namespace App\Http\Controllers;

use App\Models\Purchase;
use App\Models\PurchaseDetail;
use App\Models\PurchaseRetur; 
use App\Models\PurchaseReturDetail; 
use App\Models\Supplier;
use App\Models\Product; 
use App\Models\DetailProduct;
use App\Http\Requests\StorePurchaseReturRequest;
use App\Http\Requests\UpdatePurchaseReturRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB; 
use Illuminate\Support\Facades\Validator;

class PurchaseReturController extends Controller
{
    public function index()
    {
        // Eager load the supplier relationship
        $purchase_returs = PurchaseRetur::with('supplier')->latest()->get();

        return view('purchase_retur.index', compact('purchase_returs'));
    }


    public function create()
    {
        $suppliers = Supplier::all();  // Ambil semua data supplier dari database
        $purchases = Purchase::with('supplier')->get(); // Ambil semua data purchase dengan relasi supplier
        
        return view('purchase_retur.form', compact('suppliers', 'purchases'));
    }

    public function getPurchaseDetails($purchaseId)
    {
        // Ambil Purchase beserta supplier dan purchase_details yang terkait
        $purchase = Purchase::with(['supplier', 'purchase_details.product'])->find($purchaseId);
        
        if ($purchase) {
            return response()->json([
                'success' => true,
                'supplier' => $purchase->supplier,   // Mengambil data supplier
                'products' => $purchase->purchase_details->map(function($detail) {
                    return [
                        'id' => $detail->id,  // ID dari purchase_detail
                        'nama_produk' => $detail->product->nama_produk,  // Nama produk dari relasi product
                        'quantity' => $detail->quantity,  // Quantity dari purchase_detail
                        'base_price' => $detail->base_price,
                        'tgl_expired' => $detail->tgl_expired,  // Tanggal expired
                        'kode' => $detail->kode,
                        'detail_product_id' => $detail->detail_product_id,
                    ];
                })
            ]);
        }
        
        return response()->json(['success' => false]);
    }

    public function getPurchaseReturDetails($purchaseReturId)
    {
        // Ambil data purchase_retur_detail dengan relasi detailProduct
        $purchaseReturDetails = PurchaseReturDetail::with('product', 'detailProduct')
            ->where('purchase_retur_id', $purchaseReturId)
            ->get();
    
        // Kirimkan respons dengan data detail dan relasi
        return response()->json([
            'success' => true,
            'purchaseReturDetails' => $purchaseReturDetails
        ]);
    }
      
    
    public function store(Request $request)
    {
        $params = $request->all();
        
        // Ambil data supplier berdasarkan id yang dipilih
        $supplier = Supplier::find($params['nama_supplier']);
        
        // Generate purchase_retur ID
        $purchase_retur_id = 'RB-' . (PurchaseRetur::count() + 1);
        
        // Membuat data purchase_retur
        $purchase_retur = PurchaseRetur::create([
            'purchase_retur_id' => $purchase_retur_id,
            'status' => 'Proses',
            'purchase_id' => $params['purchase_id'],
            'tgl_retur' => $params['tgl_retur'],
            'keterangan' => $params['keterangan'],
            'supplier_id' => $params['nama_supplier'],
            'nama_perusahaan' => $params['nama_perusahaan'],
            'total_price' => $params['total'],
        ]);
        
        
        // Menyimpan data purchase_retur_detail
        if (isset($params['products'])) {
            foreach ($params['products'] as $product) {
                $productData = json_decode($product, true);
                    PurchaseReturDetail::create([
                        'purchase_retur_id' => $purchase_retur->id,
                        'kode' => $productData['kode'],  // Ambil kode produk dari purchase_detail
                        'detail_product_id' => $productData['detail_product_id'], // Ambil detail_product_id
                        'quantity' => $productData['quantity'],
                        'tgl_expired' => $productData['tgl_expired'],
                        'base_price' => $productData['base_price'],
                        'base_total' => $productData['base_price'] * $productData['quantity'],  // Menghitung total harga
                    ]);
                
            }
        }
    
        // Jika purchase_retur berhasil disimpan, lakukan pencatatan jurnal
        if ($purchase_retur) {
            DB::table('jurnal')->insert([
                'id_transaksi' => $purchase_retur->purchase_retur_id,
                'kode_akun' => '101', // Debit
                'tgl_jurnal' => $purchase_retur->tgl_retur,
                'posisi_d_c' => 'd',
                'nominal' => $purchase_retur->total_price,
                'kelompok' => 1,
                'transaksi' => 'retur pembelian',
            ]);
        
            DB::table('jurnal')->insert([
                'id_transaksi' => $purchase_retur->purchase_retur_id,
                'kode_akun' => '102', // Kredit
                'tgl_jurnal' => $purchase_retur->tgl_retur,
                'posisi_d_c' => 'c',
                'nominal' => $purchase_retur->total_price,
                'kelompok' => 1,
                'transaksi' => 'retur pembelian',
            ]);
        
            return redirect()->route('purchase_retur.index', $purchase_retur->id)->with([
                'message' => 'Data retur pembelian berhasil disimpan',
                'alert-type' => 'success'
            ]);
        }
        
        return redirect()->back()->with([
            'message' => 'Gagal untuk memproses data retur pembelian',
            'alert-type' => 'danger'
        ]);
    }

    public function update(Request $request, $id)
    {
        $purchaseRetur = PurchaseRetur::findOrFail($id);
        $changes = $request->input('changes');
        
        // Only update status if the current status is "Proses"
        if ($purchaseRetur->status == 'Proses') {
            $purchaseRetur->status = 'Selesai';
            $purchaseRetur->save();
    
            foreach ($changes as $change) {
                $purchaseReturDetail = PurchaseReturDetail::find($change['id']);
                if ($purchaseReturDetail) {
                    // Update tgl_expired_baru in detail_product
                    $detailProduct = DetailProduct::find($purchaseReturDetail->detail_product_id);
                    if ($detailProduct) {
                        $detailProduct->tgl_expired = $change['tgl_expired_baru'];
                        $detailProduct->save();
                    }
                }
            }
    
            // Insert journal entries for "retur pembelian"
            DB::table('jurnal')->insert([
                'id_transaksi' => $purchaseRetur->purchase_retur_id,
                'kode_akun' => '102',
                'tgl_jurnal' => $purchaseRetur->tgl_retur,
                'posisi_d_c' => 'd',
                'nominal' => $purchaseRetur->total_price,
                'kelompok' => 1,
                'transaksi' => 'retur pembelian',
            ]);
    
            DB::table('jurnal')->insert([
                'id_transaksi' => $purchaseRetur->purchase_retur_id,
                'kode_akun' => '101',
                'tgl_jurnal' => $purchaseRetur->tgl_retur,
                'posisi_d_c' => 'c',
                'nominal' => $purchaseRetur->total_price,
                'kelompok' => 1,
                'transaksi' => 'retur pembelian',
            ]);
    
            // Return the response with success message
            return response()->json([
                'success' => true,
                'message' => 'Data retur pembelian berhasil diselesaikan',
                'alert-type' => 'success',
            ]);
        }
    
        // If the status is not "Proses", return failure message
        return response()->json([
            'success' => false,
            'message' => 'Gagal mengubah status.',
            'alert-type' => 'error'
        ]);
    }
    

    public function show(PurchaseRetur $purchase_retur)
    {
        // Eager load purchase_retur_details, product, and detail_product
        $purchase_retur->load('purchase_retur_details.product', 'purchase_retur_details.detailProduct');
        
        return view('purchase_retur.show', compact('purchase_retur'));
    }

}