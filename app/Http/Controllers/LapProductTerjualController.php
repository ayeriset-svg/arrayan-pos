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
        // Default periode: awal bulan ini s/d hari ini.
        // (Sebelumnya tanpa default -> whereBetween(null, null) -> laporan selalu kosong.)
        $startDate = $request->input('start_date') ?: now()->startOfMonth()->toDateString();
        $endDate = $request->input('end_date') ?: now()->toDateString();
        $productId = $request->input('product_name'); // berisi id produk dari dropdown

        // Semua produk untuk dropdown filter
        $products = Product::orderBy('nama_produk')->get();

        // Produk yang ditampilkan di laporan
        $reportProducts = $productId ? $products->where('id', $productId) : $products;

        // Total qty & omzet per produk dalam periode, 1 query.
        // whereDate agar transaksi di tanggal akhir ikut terhitung (sebelumnya terpotong jam 00:00),
        // dan omzet dari base_total (harga saat transaksi), bukan harga produk saat ini.
        $sales = TransactionDetail::selectRaw('id_produk, SUM(qty) AS total_sales, SUM(base_total) AS total_revenue')
            ->whereDate('created_at', '>=', $startDate)
            ->whereDate('created_at', '<=', $endDate)
            ->groupBy('id_produk')
            ->get()
            ->keyBy('id_produk');

        $salesReports = [];
        $grandTotalRevenue = 0;

        foreach ($reportProducts as $product) {
            $row = $sales->get($product->id);

            // Hanya produk yang benar-benar terjual di periode ini yang masuk laporan
            if (!$row || (int) $row->total_sales <= 0) {
                continue;
            }

            $totalSales = $row ? (int) $row->total_sales : 0;
            $totalRevenue = $row ? (float) $row->total_revenue : 0;

            $grandTotalRevenue += $totalRevenue;

            $salesReports[] = [
                'product' => $product,
                'total_sales' => $totalSales,
                'total_revenue' => $totalRevenue
            ];
        }

        // Simpan untuk tombol "Cetak PDF" (printPDF membaca dari session; sebelumnya tidak pernah diisi)
        session([
            'salesReports' => $salesReports,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'grandTotalRevenue' => $grandTotalRevenue,
            'productName' => $productId ? optional($products->firstWhere('id', $productId))->nama_produk : null,
        ]);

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
