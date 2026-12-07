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

    /**
     * Validasi form pembelian. Mengembalikan pesan error pertama, atau null bila valid.
     */
    private function validasiPembelian(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'nama_supplier' => 'required|exists:supplier,id',
            'tgl_beli' => 'required|date',
            'metode_bayar' => 'required|in:Tunai,Transfer',
            'products' => 'required|array|min:1',
            'products.*.quantity' => 'required|integer|min:1',
            'products.*.harga_satuan' => 'required|numeric|min:0',
            'products.*.tgl_expired' => 'required|date',
        ], [
            'nama_supplier.required' => 'Supplier wajib dipilih.',
            'nama_supplier.exists' => 'Supplier tidak ditemukan.',
            'tgl_beli.required' => 'Tanggal beli wajib diisi.',
            'metode_bayar.in' => 'Metode bayar harus Tunai atau Transfer.',
            'products.required' => 'Belum ada produk di daftar pembelian. Scan / ketik kode produk lalu tekan Enter.',
            'products.*.quantity.min' => 'Jumlah setiap produk minimal 1.',
            'products.*.quantity.*' => 'Jumlah produk tidak valid.',
            'products.*.harga_satuan.*' => 'Harga satuan setiap produk wajib diisi (angka, minimal 0).',
            'products.*.tgl_expired.*' => 'Tanggal expired setiap produk wajib diisi.',
        ]);

        return $validator->fails() ? $validator->errors()->first() : null;
    }

    private function gagal($pesan)
    {
        return redirect()->back()->withInput()->with([
            'message' => $pesan,
            'alert-type' => 'error'
        ]);
    }

    /** Batch stok baru + baris detail pembelian untuk satu produk. */
    private function tambahBarisPembelian(Purchase $purchase, Product $product, $quantity, $hargaSatuan, $tglExpired)
    {
        $lastBatch = DetailProduct::where('id_produk', $product->id)->orderBy('no_produk', 'desc')->first();

        $detailProduct = DetailProduct::create([
            'id_produk' => $product->id,
            'no_produk' => $lastBatch ? $lastBatch->no_produk + 1 : 1,
            'stok' => $quantity,
            'tgl_expired' => $tglExpired,
        ]);

        PurchaseDetail::create([
            'purchase_id' => $purchase->id,
            'kode' => $product->kode,
            'detail_product_id' => $detailProduct->id,
            'quantity' => $quantity,
            'tgl_expired' => $tglExpired,
            'base_price' => $hargaSatuan,
            'base_total' => $hargaSatuan * $quantity,
        ]);
    }

    /** Total pembelian dihitung ulang dari detailnya (bukan dari angka total kiriman form). */
    private function hitungUlangTotal(Purchase $purchase)
    {
        $purchase->update([
            'total_price' => PurchaseDetail::where('purchase_id', $purchase->id)->sum('base_total'),
        ]);
    }

    /** Nomor pembelian berikutnya: B-{nomor terbesar + 1} */
    private function nextPurchaseId()
    {
        $last = DB::table('purchase')
            ->where('purchase_id', 'like', 'B-%')
            ->orderByRaw('CAST(SUBSTRING(purchase_id, 3) AS UNSIGNED) DESC')
            ->lockForUpdate()
            ->first();

        return 'B-' . ($last ? ((int) substr($last->purchase_id, 2)) + 1 : 1);
    }

    public function store(Request $request)
    {
        if ($error = $this->validasiPembelian($request)) {
            return $this->gagal($error);
        }

        $params = $request->all();

        $products = Product::whereIn('id', array_keys($params['products']))->get()->keyBy('id');
        if ($products->count() !== count($params['products'])) {
            return $this->gagal('Ada produk yang tidak ditemukan. Muat ulang halaman lalu coba lagi.');
        }

        // Semua langkah (pembelian, stok, jurnal) berhasil semua atau batal semua
        DB::transaction(function () use ($params, $products) {
            $supplier = Supplier::find($params['nama_supplier']);

            $purchase = Purchase::create([
                'purchase_id' => $this->nextPurchaseId(),
                'tgl_beli' => $params['tgl_beli'],
                'keterangan' => $params['keterangan'] ?? null,
                'supplier_id' => $supplier->id,
                'nama_perusahaan' => $supplier->nama_perusahaan,
                'metode_bayar' => $params['metode_bayar'],
                'total_price' => 0,
            ]);

            foreach ($params['products'] as $productId => $productData) {
                $this->tambahBarisPembelian(
                    $purchase,
                    $products[$productId],
                    (int) $productData['quantity'],
                    (float) $productData['harga_satuan'],
                    $productData['tgl_expired']
                );
            }

            $this->hitungUlangTotal($purchase);

            // Jurnal pembelian: D Persediaan / K Kas (tunai) atau K Bank (transfer)
            Purchase::catatJurnal($purchase->fresh());
        });

        return redirect()->route('purchase.index')->with([
            'message' => 'Data pembelian berhasil disimpan',
            'alert-type' => 'success'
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

        if ($error = $this->validasiPembelian($request)) {
            return $this->gagal($error);
        }

        $params = $request->all();

        try {
            DB::transaction(function () use ($purchase, $params) {
                $supplier = Supplier::find($params['nama_supplier']);

                $purchase->update([
                    'tgl_beli' => $params['tgl_beli'],
                    'keterangan' => $params['keterangan'] ?? null,
                    'supplier_id' => $supplier->id,
                    'nama_perusahaan' => $supplier->nama_perusahaan,
                    'metode_bayar' => $params['metode_bayar'],
                ]);

                foreach ($params['products'] as $productId => $productData) {
                    $quantity = (int) $productData['quantity'];
                    $hargaSatuan = (float) $productData['harga_satuan'];
                    $tglExpired = $productData['tgl_expired'];

                    // Produk yang baru ditambahkan saat edit: buat batch & detail baru
                    if (empty($productData['detail_product_id'])) {
                        $product = Product::find($productId);
                        if (!$product) {
                            throw new \RuntimeException('Ada produk yang tidak ditemukan. Muat ulang halaman lalu coba lagi.');
                        }
                        $this->tambahBarisPembelian($purchase, $product, $quantity, $hargaSatuan, $tglExpired);
                        continue;
                    }

                    $purchaseDetail = PurchaseDetail::where('purchase_id', $purchase->id)
                        ->where('detail_product_id', $productData['detail_product_id'])
                        ->first();
                    if (!$purchaseDetail) {
                        throw new \RuntimeException('Detail pembelian tidak ditemukan. Muat ulang halaman lalu coba lagi.');
                    }

                    // Stok batch hanya digeser sebesar SELISIH qty. Sebelumnya stok ditimpa dengan qty
                    // pembelian, sehingga barang yang sudah terjual "muncul lagi" di stok.
                    $selisih = $quantity - (int) $purchaseDetail->quantity;
                    $batch = DetailProduct::lockForUpdate()->find($purchaseDetail->detail_product_id);
                    $stokSekarang = $batch ? (int) $batch->stok : 0; // batch dihapus saat stoknya habis terjual
                    $stokBaru = $stokSekarang + $selisih;

                    if ($stokBaru < 0) {
                        $terpakai = (int) $purchaseDetail->quantity - $stokSekarang;
                        $nama = optional(Product::find($productId))->nama_produk ?? $purchaseDetail->kode;
                        throw new \RuntimeException("Qty {$nama} tidak bisa diubah menjadi {$quantity}: {$terpakai} sudah terjual/terpakai.");
                    }

                    if ($batch) {
                        $batch->update(['stok' => $stokBaru, 'tgl_expired' => $tglExpired]);
                    } elseif ($stokBaru > 0) {
                        // batch lama sudah habis & terhapus, tambahan qty jadi batch baru
                        $lastBatch = DetailProduct::where('id_produk', $productId)->orderBy('no_produk', 'desc')->first();
                        $batch = DetailProduct::create([
                            'id_produk' => $productId,
                            'no_produk' => $lastBatch ? $lastBatch->no_produk + 1 : 1,
                            'stok' => $stokBaru,
                            'tgl_expired' => $tglExpired,
                        ]);
                    }

                    $purchaseDetail->update([
                        'detail_product_id' => $batch ? $batch->id : $purchaseDetail->detail_product_id,
                        'quantity' => $quantity,
                        'tgl_expired' => $tglExpired,
                        'base_price' => $hargaSatuan,
                        'base_total' => $hargaSatuan * $quantity,
                    ]);
                }

                $this->hitungUlangTotal($purchase);

                // Tulis ulang jurnal (tanggal, nominal, dan akun Kas/Bank bisa berubah)
                Purchase::catatJurnal($purchase->fresh());
            });
        } catch (\RuntimeException $e) {
            return $this->gagal($e->getMessage());
        }

        return redirect()->route('purchase.index')->with([
            'message' => 'Data pembelian berhasil diperbarui',
            'alert-type' => 'success'
        ]);
    }

    public function show(Purchase $purchase)
    {
        // Eager load purchase_details, product, and detail_product
        $purchase->load('purchase_details.product', 'purchase_details.detailProduct');
        
        return view('purchase.show', compact('purchase'));
    }

}