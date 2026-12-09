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

        // Cegah server error bila form ter-submit tanpa produk di keranjang
        if (empty($params['products'])) {
            return redirect()->back()->with([
                'message' => 'Keranjang masih kosong. Scan / ketik kode produk lalu tekan Enter.',
                'alert-type' => 'error'
            ]);
        }

        if (!in_array($params['metode_bayar'] ?? '', ['Tunai', 'QRIS', 'Transfer'], true)) {
            return redirect()->back()->with([
                'message' => 'Metode bayar tidak valid.',
                'alert-type' => 'error'
            ]);
        }

        // Hanya item dengan qty > 0 (item yang dihapus dari keranjang bisa tersisa tanpa qty)
        $items = [];
        foreach ($params['products'] as $productId => $productData) {
            $qty = (int) ($productData['quantity'] ?? 0);
            if ($qty > 0) {
                $items[$productId] = $qty;
            }
        }
        if (empty($items)) {
            return redirect()->back()->with([
                'message' => 'Keranjang masih kosong. Scan / ketik kode produk lalu tekan Enter.',
                'alert-type' => 'error'
            ]);
        }

        try {
            $transaction = DB::transaction(function () use ($params, $items) {
                return $this->simpanPenjualan($params, $items);
            });
        } catch (\RuntimeException $e) {
            // Stok kurang / uang kurang: semua perubahan dibatalkan (rollback), tampilkan pesan
            return redirect()->back()->with([
                'message' => $e->getMessage(),
                'alert-type' => 'error'
            ]);
        }

        return redirect()->route('transactions.show', $transaction->id)->with([
            'message' => 'Transaksi ' . $transaction->transaction_code . ' berhasil disimpan',
            'alert-type' => 'success',
            'show_print_prompt' => true,
        ]);
    }

    /**
     * Simpan penjualan + kurangi stok + jurnal. Dipanggil di dalam DB::transaction.
     * Melempar RuntimeException (pesan untuk kasir) bila stok / uang diterima tidak cukup.
     */
    private function simpanPenjualan(array $params, array $items)
    {
        $today = now()->toDateString();

        // 1. Cek & kunci stok semua produk dulu sebelum menyimpan apa pun.
        //    Stok diambil dari batch yang BELUM kedaluwarsa, mulai dari tanggal kedaluwarsa terdekat (FEFO).
        $lines = [];
        $total = 0;
        foreach ($items as $productId => $qty) {
            $product = Product::findOrFail($productId);

            $batches = DetailProduct::where('id_produk', $product->id)
                ->where('stok', '>', 0)
                ->whereDate('tgl_expired', '>=', $today)
                ->orderBy('tgl_expired')
                ->orderBy('no_produk')
                ->lockForUpdate()
                ->get();

            $available = (int) $batches->sum('stok');
            if ($available < $qty) {
                $expired = (int) DetailProduct::where('id_produk', $product->id)
                    ->where('stok', '>', 0)
                    ->whereDate('tgl_expired', '<', $today)
                    ->sum('stok');
                $pesan = "Stok {$product->nama_produk} tidak cukup: diminta {$qty}, tersedia {$available}.";
                if ($expired > 0) {
                    $pesan .= " ({$expired} lainnya sudah kedaluwarsa dan tidak dijual.)";
                }
                throw new \RuntimeException($pesan);
            }

            $subtotal = (float) $product->harga_produk * $qty;
            $total += $subtotal;
            $lines[] = compact('product', 'qty', 'batches', 'subtotal');
        }

        // 2. Total dihitung di server dari harga produk (tidak memakai total kiriman form)
        $acceptClean = str_replace('.', '', (string) ($params['accept'] ?? '0'));
        $accept = (float) $acceptClean;
        if ($accept < $total) {
            throw new \RuntimeException('Uang diterima (' . rupiah($accept) . ') kurang dari total belanja (' . rupiah($total) . ').');
        }

        $transaction = Transaction::create([
            'transaction_code' => $this->nextTransactionCode(),
            'nama_kasir' => auth()->user()->name,
            'nama_customer' => $params['nama_customer'],
            'metode_bayar' => $params['metode_bayar'],
            'total_price' => $total,
            'accept' => $accept,
            'return' => $accept - $total,
        ]);

        // 3. Detail transaksi + kurangi stok dari beberapa batch
        foreach ($lines as $line) {
            TransactionDetail::create([
                'transaction_id' => $transaction->id,
                'id_produk' => $line['product']->id,
                'qty' => $line['qty'],
                'nama_produk' => $line['product']->nama_produk,
                'base_price' => $line['product']->harga_produk,
                'base_total' => $line['subtotal'],
            ]);

            $sisa = $line['qty'];
            foreach ($line['batches'] as $batch) {
                if ($sisa <= 0) {
                    break;
                }
                $ambil = min($sisa, (int) $batch->stok);
                $batch->stok -= $ambil;
                $sisa -= $ambil;

                // perilaku lama dipertahankan: batch yang habis dihapus
                if ($batch->stok <= 0) {
                    $batch->delete();
                } else {
                    $batch->save();
                }
            }
        }

        // 4. Jurnal penjualan (ikut di dalam DB transaction yang sama):
        //    D Kas (tunai) / D Bank (QRIS, transfer)  -  K Penjualan
        $akunUang = \App\Models\Purchase::akunPembayaran($transaction->metode_bayar);
        foreach ([[$akunUang, 'd'], [config('akun.penjualan'), 'c']] as [$akun, $posisi]) {
            DB::table('jurnal')->insert([
                'id_transaksi' => $transaction->transaction_code,
                'kode_akun' => $akun,
                'tgl_jurnal' => $transaction->created_at,
                'posisi_d_c' => $posisi,
                'nominal' => $transaction->total_price,
                'kelompok' => 1,
                'transaksi' => 'penjualan',
            ]);
        }

        return $transaction;
    }

    /** Kode penjualan berikutnya: J-{nomor terbesar + 1} */
    private function nextTransactionCode()
    {
        $lastTransaction = DB::table('transactions')
            ->where('transaction_code', 'like', 'J-%')
            ->orderByRaw('CAST(SUBSTRING(transaction_code, 3) AS UNSIGNED) DESC')
            ->lockForUpdate()
            ->first();

        $next = $lastTransaction ? ((int) substr($lastTransaction->transaction_code, 2)) + 1 : 1;

        return 'J-' . $next;
    }

    public function show(Transaction $transaction){
        return view('transactions.show', compact('transaction'));
    }

    public function print_struck(Transaction $transaction){        
        
        return view('transactions.nota', compact('transaction'));
    }
}
