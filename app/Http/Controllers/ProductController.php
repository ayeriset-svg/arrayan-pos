<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\DetailProduct;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $product = Product::with('detailProduct')->get(); // Mengambil semua produk beserta relasi detail_product

        // Jika perlu, bisa menambahkan total stok untuk setiap produk
        foreach ($product as $p) {
            $p->total_stok = $p->detailProduct->sum('stok'); // Menghitung total stok dari detail_product
        }

        $kategoriList = Product::KATEGORI_LIST;

        return view('product.index', compact('product', 'kategoriList')); // Ganti dengan nama view yang sesuai
    }

    public function store(Request $request)
    {
        $request->validate([
            'kode' => 'required',
            'nama_produk' => 'required',
            'kategori' => ['required', Rule::in(Product::KATEGORI_LIST)],
            'harga_produk' => 'required|numeric',
        ]);
        $duplicate = Product::where('kode', $request->input('kode'))->exists();

        if ($duplicate) {
            // Jika kode akun sudah ada, redirect kembali dengan pesan error
            $notification = array(
                'message' => 'Kode produk sudah ada!',
                'alert-type' => 'error'
            );
            return redirect()->route('product.index')->with($notification);
        }

        Product::create($request->all());

        $notification = array(
            'message' => 'Data produk berhasil ditambah!',
            'alert-type' => 'success'
        );
 
        return redirect()->route('product.index')->with($notification);
    }

    public function edit($id)
    {
        $product = Product::findOrFail($id);
        return view('product.edit', compact('product'));
    }

    public function update(Request $request, $id)
    {
        $product = Product::findOrFail($id);

        $allowedKategori = Product::KATEGORI_LIST;
        if ($product->kategori && !in_array($product->kategori, $allowedKategori, true)) {
            $allowedKategori[] = $product->kategori;
        }

        $request->validate([
            'kode' => 'required',
            'nama_produk' => 'required',
            'kategori' => ['required', Rule::in($allowedKategori)],
            'harga_produk' => 'required|numeric',
        ]);

        $duplicate = Product::where('kode', $request->input('kode'))
                        ->where('id', '!=', $id) 
                        ->exists();

        if ($duplicate) {
            $notification = array(
                'message' => 'Kode produk sudah ada!',
                'alert-type' => 'error'
            );
            return redirect()->route('product.index')->with($notification);
        }

        $product->update($request->all());

        $notification = array(
            'message' => 'Data produk berhasil diubah!',
            'alert-type' => 'success'
        );

        return redirect()->route('product.index')->with($notification);
    }

    public function destroy($id)
    {
        //hapus dari database
        $product = Product::findOrFail($id);

        // Produk yang sudah punya riwayat penjualan/pembelian atau masih ada stoknya tidak boleh dihapus
        if (\App\Models\TransactionDetail::where('id_produk', $product->id)->exists()
            || \App\Models\PurchaseDetail::where('kode', $product->kode)->exists()
            || DetailProduct::where('id_produk', $product->id)->where('stok', '>', 0)->exists()) {
            return redirect()->route('product.index')->with([
                'message' => 'Produk ini sudah punya riwayat transaksi / masih ada stok, tidak bisa dihapus.',
                'alert-type' => 'error'
            ]);
        }

        DetailProduct::where('id_produk', $product->id)->delete();
        $product->delete();

        $notification = array(
            'message' => 'Data produk berhasil dihapus!',
            'alert-type' => 'success'
        );

        return redirect()->route('product.index')->with($notification);
    }

    public function show($id)
    {
        $product = Product::with('detailProduct')->findOrFail($id);

        // Ambil produk terakhir yang ada, atau jika tidak ada, set no_produk ke 1
        $lastDetail = DetailProduct::where('id_produk', $id)->latest()->first();
        $no_produk = $lastDetail ? (intval($lastDetail->no_produk) + 1) : 1; // Jika tidak ada, mulai dari 1

        // Kirim no_produk ke view
        return view('product.show', compact('product', 'no_produk'));
    }

}
