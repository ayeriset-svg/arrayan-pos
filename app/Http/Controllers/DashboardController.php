<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use App\Models\Supplier;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Models\Purchase;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index()
    {
        // Menyaring data untuk produk, transaksi, dan pemasok
        $product = Product::count();
        $transaction_today = Transaction::whereDate('created_at', Carbon::today())->count();
        $tanggal_hari_ini = Carbon::today()->toDateString();
        $revenuetoday = Transaction::whereDate('created_at', $tanggal_hari_ini)->sum('total_price');
        $supplier = Supplier::count();

        // Variabel untuk total pendapatan bulan ini
        $total_revenue = 0;
        $laba_rugi = 0;  // Jika diperlukan untuk menghitung laba/rugi

        // Menghitung total pendapatan bulan ini
        $tanggal_awal = Carbon::now()->startOfMonth(); // Awal bulan ini
        $tanggal_akhir = Carbon::now()->endOfMonth();  // Akhir bulan ini

        // Array untuk data tanggal dan pendapatan per hari
        $data_tanggal = [];
        $data_pendapatan = [];

        // Menghitung pendapatan per hari dalam bulan ini
        while ($tanggal_awal <= $tanggal_akhir) {
            $data_tanggal[] = (int) $tanggal_awal->format('d');
            $revenue = Transaction::whereDate('created_at', $tanggal_awal)->sum('total_price');
            $data_pendapatan[] = $revenue;
            $total_revenue += $revenue;

            // Pindah ke tanggal berikutnya
            $tanggal_awal->addDay();
        }

        // Menghitung total pembelian bulan ini
        $total_purchase = Purchase::whereMonth('tgl_beli', Carbon::now()->month)
            ->whereYear('tgl_beli', Carbon::now()->year)
            ->sum('total_price');

        // Menghitung jumlah transaksi bulan ini
        $total_transactions_month = Transaction::whereMonth('created_at', Carbon::now()->month)
            ->whereYear('created_at', Carbon::now()->year)
            ->count();

        // Ambil data penjualan per hari dari 15 hari sebelum dan 15 hari sesudah hari ini
        $daily_labels = [];
        $daily_revenue = [];

        // Loop untuk 15 hari sebelumnya dan 15 hari setelahnya
        $start_date = Carbon::today()->subDays(15); // 15 hari sebelumnya
        $end_date = Carbon::today()->addDays(15); // 15 hari setelahnya
        for ($date = $start_date; $date <= $end_date; $date->addDay()) {
            $daily_labels[] = $date->format('Y-m-d');
            $revenue = Transaction::whereDate('created_at', $date)->sum('total_price');
            $daily_revenue[] = $revenue;
        }

        // Menghitung penjualan per bulan dalam 1 tahun
        $monthly_labels = [];
        $monthly_revenue = [];

        // Ambil data penjualan per bulan untuk 12 bulan terakhir
        for ($i = 0; $i < 12; $i++) {
            $month = Carbon::now()->subMonths($i);
            $monthly_labels[] = $month->format('F Y');
            $monthly_revenue[] = Transaction::whereYear('created_at', $month->year)
                ->whereMonth('created_at', $month->month)
                ->sum('total_price');
        }

        // Ambil data penjualan untuk 5 tahun terakhir
        $yearly_labels = [];
        $yearly_revenue = [];
        
        $currentYear = Carbon::now()->year;
        // Ambil data penjualan dari 5 tahun terakhir
        for ($i = 0; $i < 5; $i++) {
            $year = $currentYear - $i;
            $yearly_labels[] = $year;
            $revenue = Transaction::whereYear('created_at', $year)->sum('total_price');
            $yearly_revenue[] = $revenue;
        }

        // Ambil data produk terlaris (5 produk terlaris)
        $top_products = TransactionDetail::select('id_produk', DB::raw('sum(qty) as total_sales'))
            ->groupBy('id_produk')
            ->orderBy('total_sales', 'desc')
            ->take(5)  // Ambil 5 produk terlaris
            ->with('product')  // Memuat relasi product untuk setiap detail transaksi
            ->get();

        // Ambil data nama produk dan total penjualan
        $top_product_labels = $top_products->map(function ($productDetail) {
            return $productDetail->product->nama_produk;  // Mengakses nama_produk dari relasi Product
        });

        $top_product_sales = $top_products->map(function ($productDetail) {
            return $productDetail->total_sales;
        });


        // Kirimkan data ke view
        return view('dashboard', compact(
            'transaction_today', 
            'supplier', 
            'product', 
            'total_revenue', 
            'revenuetoday', 
            'data_tanggal', 
            'data_pendapatan', 
            'total_purchase', 
            'total_transactions_month', 
            'daily_labels', 
            'daily_revenue', 
            'monthly_labels', 
            'monthly_revenue', 
            'yearly_labels', 
            'yearly_revenue',
            'top_product_labels',
            'top_product_sales'
        ));
    }
}
