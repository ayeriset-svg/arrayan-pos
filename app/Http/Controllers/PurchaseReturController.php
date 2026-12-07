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

        $validator = Validator::make($params, [
            'purchase_id' => 'required|exists:purchase,id',
            'tgl_retur' => 'required|date',
            'products' => 'required|array|min:1',
        ], [
            'purchase_id.*' => 'Pilih pembelian yang akan diretur.',
            'tgl_retur.*' => 'Tanggal retur wajib diisi.',
            'products.*' => 'Belum ada produk yang diretur.',
        ]);
        if ($validator->fails()) {
            return redirect()->back()->withInput()->with([
                'message' => $validator->errors()->first(),
                'alert-type' => 'error'
            ]);
        }

        $purchase = Purchase::findOrFail($params['purchase_id']);

        // Harga & batas qty diambil dari detail pembelian aslinya, bukan dari kiriman form
        // (sebelumnya total retur = angka "total" dari form, bisa diisi berapa saja).
        $lines = [];
        $total = 0;
        foreach ($params['products'] as $product) {
            $productData = json_decode($product, true) ?: [];
            $qty = (int) ($productData['quantity'] ?? 0);

            $purchaseDetail = PurchaseDetail::where('purchase_id', $purchase->id)
                ->where('detail_product_id', $productData['detail_product_id'] ?? 0)
                ->first();

            if (!$purchaseDetail || $qty < 1) {
                return redirect()->back()->withInput()->with([
                    'message' => 'Data produk retur tidak valid. Muat ulang halaman lalu coba lagi.',
                    'alert-type' => 'error'
                ]);
            }

            $sudahDiretur = (int) PurchaseReturDetail::join('purchase_retur', 'purchase_retur.id', '=', 'purchase_retur_detail.purchase_retur_id')
                ->where('purchase_retur.purchase_id', $purchase->id)
                ->where('purchase_retur_detail.detail_product_id', $purchaseDetail->detail_product_id)
                ->sum('purchase_retur_detail.quantity');

            if ($qty + $sudahDiretur > (int) $purchaseDetail->quantity) {
                return redirect()->back()->withInput()->with([
                    'message' => "Qty retur {$purchaseDetail->kode} melebihi qty pembelian ({$purchaseDetail->quantity}, sudah diretur {$sudahDiretur}).",
                    'alert-type' => 'error'
                ]);
            }

            $subtotal = (float) $purchaseDetail->base_price * $qty;
            $total += $subtotal;
            $lines[] = [
                'kode' => $purchaseDetail->kode,
                'detail_product_id' => $purchaseDetail->detail_product_id,
                'quantity' => $qty,
                'tgl_expired' => $purchaseDetail->tgl_expired,
                'base_price' => $purchaseDetail->base_price,
                'base_total' => $subtotal,
            ];
        }

        $purchase_retur = DB::transaction(function () use ($params, $purchase, $lines, $total) {
            $last = DB::table('purchase_retur')
                ->where('purchase_retur_id', 'like', 'RB-%')
                ->orderByRaw('CAST(SUBSTRING(purchase_retur_id, 4) AS UNSIGNED) DESC')
                ->lockForUpdate()
                ->first();

            $purchase_retur = PurchaseRetur::create([
                'purchase_retur_id' => 'RB-' . ($last ? ((int) substr($last->purchase_retur_id, 3)) + 1 : 1),
                'status' => 'Proses',
                'purchase_id' => $purchase->id,
                'tgl_retur' => $params['tgl_retur'],
                'keterangan' => $params['keterangan'] ?? null,
                'supplier_id' => $purchase->supplier_id,
                'nama_perusahaan' => $purchase->nama_perusahaan,
                'total_price' => $total,
            ]);

            foreach ($lines as $line) {
                PurchaseReturDetail::create(['purchase_retur_id' => $purchase_retur->id] + $line);
            }

            return $purchase_retur;
        });

        // Jika purchase_retur berhasil disimpan, lakukan pencatatan jurnal
        if ($purchase_retur) {
            DB::table('jurnal')->insert([
                'id_transaksi' => $purchase_retur->purchase_retur_id,
                'kode_akun' => config('akun.kas'), // Debit
                'tgl_jurnal' => $purchase_retur->tgl_retur,
                'posisi_d_c' => 'd',
                'nominal' => $purchase_retur->total_price,
                'kelompok' => 1,
                'transaksi' => 'retur pembelian',
            ]);
        
            DB::table('jurnal')->insert([
                'id_transaksi' => $purchase_retur->purchase_retur_id,
                'kode_akun' => config('akun.persediaan'), // Kredit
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
        $changes = (array) $request->input('changes', []);
        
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
                'kode_akun' => config('akun.persediaan'),
                'tgl_jurnal' => $purchaseRetur->tgl_retur,
                'posisi_d_c' => 'd',
                'nominal' => $purchaseRetur->total_price,
                'kelompok' => 1,
                'transaksi' => 'retur pembelian',
            ]);
    
            DB::table('jurnal')->insert([
                'id_transaksi' => $purchaseRetur->purchase_retur_id,
                'kode_akun' => config('akun.kas'),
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