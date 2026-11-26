<?php

namespace App\Http\Controllers;

use App\Models\Purchase; 
use App\Models\PurchaseDetail; 
use App\Models\Supplier;
use App\Models\Product; 
use App\Models\DetailProduct;
use App\Http\Requests\StorePurchaseRequest;
use App\Http\Requests\UpdatePurchaseRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB; 
use Illuminate\Support\Facades\Validator;

class PurchaseController extends Controller
{
    public function index()
    {
        // Eager load the supplier relationship
        $purchases = Purchase::with('supplier')->latest()->get();

        return view('purchase.index', compact('purchases'));
    }


    public function create()
    {
        $suppliers = Supplier::all();  // Ambil semua data supplier dari database
        return view('purchase.form', compact('suppliers'));
    }

    public function store(Request $request)
    {
        $params = $request->all();    
        // Ambil data supplier berdasarkan id yang dipilih
        $supplier = Supplier::find($params['nama_supplier']);
        
        // Generate purchase ID
        $purchase_id = 'B-' . (Purchase::count() + 1);
        
        // Initialize total price
        $totalPrice = 0;
        
        // Membuat data purchase
        $purchase = Purchase::create([
            'purchase_id' => $purchase_id,
            'tgl_beli' => $params['tgl_beli'],
            'keterangan' => $params['keterangan'],
            'supplier_id' => $params['nama_supplier'],
            'nama_perusahaan' => $supplier->nama_perusahaan,
            'metode_bayar' => $params['metode_bayar'],
            'total_price' => 0,  // Will update after processing products
        ]);

        // Proses produk dalam keranjang
        foreach ($params['products'] as $productId => $productData) {
            $quantity = $productData['quantity'] ?? 0;
            $hargaSatuan = $productData['harga_satuan'] ?? 0;  // Get harga_satuan from form
            $tglExpired = $productData['tgl_expired'] ?? null;

            // Get product data
            $product = Product::findOrFail($productId);

            // Calculate the base total (harga_satuan * quantity)
            $baseTotal = $hargaSatuan * $quantity;

            // Add to total purchase price
            $totalPrice += $baseTotal;

            // Menambahkan data baru di detail_product dengan tgl_expired
            $existingDetailProduct = DetailProduct::where('id_produk', $product->id)->orderBy('no_produk', 'desc')->first();
            $no_produk = $existingDetailProduct ? $existingDetailProduct->no_produk + 1 : 1;
            
            // Menambahkan detail produk ke dalam pembelian
            $detailProduct = DetailProduct::create([
                'id_produk' => $product->id,
                'no_produk' => $no_produk,
                'stok' => $quantity,
                'tgl_expired' => $tglExpired,  // Tanggal kadaluarsa yang dipilih
            ]);

            // Save purchase detail (include harga_satuan and base_total)
            $purchaseDetail = PurchaseDetail::create([
                'purchase_id' => $purchase->id,
                'kode' => $product->kode,
                'detail_product_id' => $detailProduct->id,
                'quantity' => $quantity,
                'tgl_expired' => $tglExpired,
                'base_price' => $hargaSatuan,  // Use the harga_satuan from form
                'base_total' => $baseTotal,  // Calculate the total for this product
            ]);
        }

        // Update total_price after processing all products
        $purchase->update(['total_price' => $totalPrice]);


        if ($purchase) {
            DB::table('jurnal')->insert([
                'id_transaksi' => $purchase->purchase_id,
                'kode_akun' => '102', // Debit
                'tgl_jurnal' => $purchase->tgl_beli,
                'posisi_d_c' => 'd',
                'nominal' => $purchase->total_price,
                'kelompok' => 1,
                'transaksi' => 'pembelian',
            ]);
    
            DB::table('jurnal')->insert([
                'id_transaksi' => $purchase->purchase_id,
                'kode_akun' => '101', // Kredit
                'tgl_jurnal' => $purchase->tgl_beli,
                'posisi_d_c' => 'c',
                'nominal' => $purchase->total_price,
                'kelompok' => 1,
                'transaksi' => 'pembelian',
            ]);
    
            return redirect()->route('purchase.index', $purchase->id)->with([
                'message' => 'Data pembelian berhasil disimpan',
                'alert-type' => 'success'
            ]);
        }
    
        return redirect()->back()->with([
            'message' => 'Gagal untuk memproses data pembelian',
            'alert-type' => 'danger'
        ]);
    }

    public function edit($id)
    {
        $purchase = Purchase::findOrFail($id);
        $suppliers = Supplier::all(); // Get all suppliers to display in the select dropdown
        
        return view('purchase.edit', compact('purchase', 'suppliers'));
    }

    public function update(Request $request, $id)
    {
        $purchase = Purchase::findOrFail($id);
        $params = $request->all();
        
        // Update the purchase data
        $purchase->update([
            'tgl_beli' => $params['tgl_beli'],
            'keterangan' => $params['keterangan'],
            'supplier_id' => $params['nama_supplier'],
            'nama_perusahaan' => Supplier::find($params['nama_supplier'])->nama_perusahaan,
            'metode_bayar' => $params['metode_bayar'],
            'total_price' => $params['total'],
        ]);
        
        // Update existing purchase details
        foreach ($params['products'] as $productId => $productData) {
            if (isset($productData['detail_product_id'])) {
                $quantity = $productData['quantity'];
                $tglExpired = $productData['tgl_expired'];
                $hargaSatuan = isset($productData['harga_satuan']) ? $productData['harga_satuan'] : 0;  // Handle the harga_satuan input
                
                $purchaseDetail = PurchaseDetail::where('purchase_id', $purchase->id)
                                                ->where('detail_product_id', $productData['detail_product_id'])
                                                ->first();
                
                if ($purchaseDetail) {
                    $baseTotal = $hargaSatuan * $quantity; // Calculate the base total based on harga_satuan
                    
                    // Update the purchase detail with the new quantity and price
                    $purchaseDetail->update([
                        'quantity' => $quantity,
                        'tgl_expired' => $tglExpired,
                        'base_price' => $hargaSatuan,  // Update the base price with the manual input
                        'base_total' => $baseTotal,  // Update the base total
                    ]);
            
                    $detailProduct = DetailProduct::find($productData['detail_product_id']);
                    if ($detailProduct) {
                        // Update the stock and expiry date for the related detail product
                        $detailProduct->update([
                            'stok' => $quantity,
                            'tgl_expired' => $tglExpired,
                        ]);
                    }
                }
            } else {
                return redirect()->back()->withErrors(['error' => 'Detail product ID missing']);
            }
        }
        
        // Update journal
        if ($purchase) {
            // Format tgl_jurnal with Carbon for correct format
            $tgl_jurnal = \Carbon\Carbon::parse($purchase->tgl_beli)->format('Y-m-d'); // Format to YYYY-MM-DD
        
            // Ensure nominal is a valid number
            $nominal = (float)$purchase->total_price;  // Convert to float to ensure numeric value
        
            // Update journal for Debit (kode_akun = 102)
            DB::table('jurnal')->where('id_transaksi', $purchase->purchase_id)->where('kode_akun', '102')->update([
                'tgl_jurnal' => $tgl_jurnal,
                'posisi_d_c' => 'd',
                'nominal' => $nominal,
                'kelompok' => 1,
                'transaksi' => 'pembelian',
            ]);
        
            // Update journal for Credit (kode_akun = 101)
            DB::table('jurnal')->where('id_transaksi', $purchase->purchase_id)->where('kode_akun', '101')->update([
                'tgl_jurnal' => $tgl_jurnal,
                'posisi_d_c' => 'c',
                'nominal' => $nominal,
                'kelompok' => 1,
                'transaksi' => 'pembelian',
            ]);
        
            return redirect()->route('purchase.index')->with([
                'message' => 'Data pembelian berhasil diperbarui',
                'alert-type' => 'success'
            ]);
        }
    }   

    public function show(Purchase $purchase)
    {
        // Eager load purchase_details, product, and detail_product
        $purchase->load('purchase_details.product', 'purchase_details.detailProduct');
        
        return view('purchase.show', compact('purchase'));
    }

}