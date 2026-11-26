<?php

namespace App\Http\Controllers;

use PDF;
use Illuminate\Support\Facades\View;
use App\Models\Product;
use App\Models\TransactionDetail;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class LapProductTerjualController extends Controller
{
    public function product_terjual(Request $request)
    {
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $productId = $request->input('product_name'); // Ambil nama produk dari input

        // Query produk berdasarkan filter
        $query = Product::query();

        // Jika nama produk dipilih, filter berdasarkan nama produk
        if ($productId) {
            $query->where('id', $productId);
        }

        // Ambil semua produk setelah diterapkan filter
        $products = $query->get();

        $salesReports = [];
        $grandTotalRevenue = 0; // Variabel untuk menyimpan grand total pendapatan

        foreach ($products as $product) {
            // Hitung total penjualan untuk produk dalam rentang tanggal
            $totalSales = TransactionDetail::where('id_produk', $product->id)
                ->whereBetween('created_at', [$startDate, $endDate])
                ->sum('qty');

            // Jika tidak ada penjualan, set total sales dan total revenue ke 0
            if ($totalSales == 0) {
                $totalRevenue = 0;
            } else {
                $totalRevenue = $totalSales * $product->harga_produk;
            }

            // Tambahkan total revenue ke grand total
            $grandTotalRevenue += $totalRevenue;

            // Simpan data laporan penjualan
            $salesReports[] = [
                'product' => $product,
                'total_sales' => $totalSales,
                'total_revenue' => $totalRevenue
            ];
        }

        // Kirim data ke view
        return view('reports.product_terjual', compact('salesReports', 'startDate', 'endDate', 'grandTotalRevenue', 'products'));
    }

    public function printPDF(Request $request)
    {
        // Ambil data laporan penjualan dari session
        $salesReports = session('salesReports');
        $startDate = session('startDate');
        $endDate = session('endDate');
        $grandTotalRevenue = session('grandTotalRevenue');
        $productName = session('productName'); // Nama produk yang dipilih

        // Jika tidak ada data laporan, redirect ke halaman laporan dengan pesan error
        if (!$salesReports) {
            return redirect()->route('reports.product_terjual')->with('error', 'Tidak ada data yang tersedia untuk mencetak PDF');
        }

        // Buat PDF dari data yang ada
        $pdf = PDF::loadView('reports.exports.product_terjual-pdf', compact('salesReports', 'startDate', 'endDate', 'grandTotalRevenue'));

        // Membuat nama file berdasarkan periode dan nama produk yang dipilih
        $fileName = 'laporan_penjualan';
        if ($productName) {
            $fileName .= '_' . $productName;
        }
        $fileName .= '_' . $startDate . '_to_' . $endDate . '.pdf';
        
        // Unduh file PDF dengan nama yang baru
        return $pdf->download($fileName);
    }
}
