<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\DetailProduct;
use App\Models\Transaction;
use Illuminate\Http\Request;
use App\Models\TransactionDetail;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB; // untuk query 

class TransactionController extends Controller
{
    public function index(){
        $transactions = Transaction::latest()->get();

        return view('transactions.index', compact('transactions'));
    }

    public function store(Request $request)
    {
        $params = $request->all();

        // Transaction logic inside a DB transaction
        $transaction = \DB::transaction(function() use ($params) {
            // Get the last transaction code from the database, order by descending to get the latest one
            $lastTransaction = \DB::table('transactions') // Gantilah 'transactions' dengan nama tabel yang sesuai
                ->where('transaction_code', 'like', 'J-%') // Pastikan hanya mengambil kode transaksi yang diawali dengan 'J-'
                ->orderByRaw('CAST(SUBSTRING(transaction_code, 3) AS UNSIGNED) DESC') // Pengurutan berdasarkan angka setelah 'J-'
                ->first();

            // Setel nomor transaksi awal menjadi 1 jika tidak ada transaksi sebelumnya
            $nextTransactionNumber = 1;

            // Jika ada transaksi sebelumnya, ekstrak nomor dan tambah satu
            if ($lastTransaction) {
                // Ekstrak bagian angka dari kode transaksi
                $lastTransactionNumber = (int)substr($lastTransaction->transaction_code, 2); // Menghapus bagian 'J-'
                $nextTransactionNumber = $lastTransactionNumber + 1;
            }

            // Buat kode transaksi baru dalam format J-{nomor transaksi}
            $transactionCode = 'J-' . $nextTransactionNumber;


            // Generate transaction parameters
            $transactionParams = [
                'transaction_code' => $transactionCode,
                'nama_kasir' => auth()->user()->name,
                'nama_customer' => $params['nama_customer'],
                'metode_bayar' => $params['metode_bayar'],
                'total_price' => $params['total'],
                'accept' => $params['accept'],
                'return' => $params['return'],
            ];

            // Create a new transaction
            $transaction = Transaction::create($transactionParams);

            // Process each product in the cart
            foreach ($params['products'] as $productId => $productData) {
                // Memastikan 'quantity' ada untuk setiap produk
                $quantity = isset($productData['quantity']) ? $productData['quantity'] : 0;  // Default ke 0 jika tidak ada quantity
            
                // Memastikan bahwa produk yang dimaksud ada di database
                $product = Product::findOrFail($productId);

                // Proses transaksi dan detail produk
                $orderProductParams = [
                    'transaction_id' => $transaction->id,
                    'id_produk' => $product->id,
                    'qty' => $quantity, // Quantity from the form
                    'nama_produk' => $product->nama_produk,
                    'base_price' => $product->harga_produk,
                    'base_total' => $product->harga_produk * $quantity, // Base total calculation with quantity
                ];

                // Tambahkan ke detail transaksi
                TransactionDetail::create($orderProductParams);

                // Update stok produk di detail_product berdasarkan no_produk
                $detailProduct = DetailProduct::where('id_produk', $product->id)
                                            ->where('stok', '>=', $quantity)  // Pastikan stok cukup
                                            ->orderBy('no_produk', 'asc')    // Pilih berdasarkan no_produk
                                            ->first();

                if ($detailProduct) {
                    $detailProduct->stok -= $quantity; // Kurangi stok
                    $detailProduct->save(); // Simpan perubahan stok
                    
                    // Jika stok produk menjadi 0, hapus dari detail_product
                    if ($detailProduct->stok <= 0) {
                        $detailProduct->delete(); // Hapus jika stok mencapai 0
                    }
                } else {
                    // Jika stok tidak cukup atau tidak ditemukan, tampilkan pesan error atau lakukan penanganan
                    throw new \Exception("Stok tidak cukup untuk produk: {$product->nama_produk}");
                }
            }

            return $transaction;
        });

        // After the transaction, log journal entries
        if ($transaction) {
            DB::table('jurnal')->insert([
                'id_transaksi' => $transaction->transaction_code,
                'kode_akun' => '101',
                'tgl_jurnal' => $transaction->created_at,
                'posisi_d_c' => 'd',
                'nominal' => $transaction->total_price,
                'kelompok' => 1,
                'transaksi' => 'penjualan',
            ]);

            DB::table('jurnal')->insert([
                'id_transaksi' => $transaction->transaction_code,
                'kode_akun' => '401',
                'tgl_jurnal' => $transaction->created_at,
                'posisi_d_c' => 'c',
                'nominal' => $transaction->total_price,
                'kelompok' => 1,
                'transaksi' => 'penjualan',
            ]);

            return redirect()->route('transactions.show', $transaction->id)->with([
                'message' => 'Success order',
                'alert-type' => 'success'
            ]);
        }

        return redirect()->back()->with([
            'message' => 'Failed to process transaction',
            'alert-type' => 'danger'
        ]);
    }
    
    public function show(Transaction $transaction){
        return view('transactions.show', compact('transaction'));
    }

    public function print_struck(Transaction $transaction){        
        
        return view('transactions.nota', compact('transaction'));
    }
}
