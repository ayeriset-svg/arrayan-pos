<?php

namespace App\Http\Controllers;

use PDF;
use App\Models\Transaction;
use App\Models\Purchase;
use App\Models\PurchaseRetur;
use Illuminate\Http\Request;
use App\Exports\RevenueExport;
use App\Exports\PurchaseExport;
use App\Exports\PurchaseReturExport;
use App\Http\Controllers\Controller;
use Maatwebsite\Excel\Facades\Excel;

class ReportController extends Controller
{
    public function revenue(Request $request)
	{
		$startDate = $request->input('start');
		$endDate = $request->input('end');

		// Memastikan bahwa jika start date atau end date kosong, kita redirect tanpa filter
		if ($startDate && !$endDate) {
			return redirect('reports/revenue');
		}

		if (!$startDate && $endDate) {
			return redirect('reports/revenue');
		}

		// Menghapus batasan rentang tanggal yang hanya sebulan
		if ($startDate && $endDate) {
			if (strtotime($endDate) < strtotime($startDate)) {
				return redirect('reports/revenue');
			}
		} else {
			$currentDate = date('Y-m-d');
			$startDate = date('Y-m-01', strtotime($currentDate));
			$endDate = date('Y-m-t', strtotime($currentDate));
		}

		$reports = [];
		$total_revenue = 0;

		// Loop untuk mengakses data transaksi per hari dalam rentang tanggal yang diberikan
		while (strtotime($startDate) <= strtotime($endDate)) {
			$date = $startDate;
			$startDate = date('Y-m-d', strtotime("+1 day", strtotime($startDate)));

			// Mendapatkan total revenue (penjualan) untuk tanggal ini
			$revenue = Transaction::where('created_at', 'LIKE', "%$date%")->sum('total_price'); 

			// Mendapatkan jumlah transaksi yang terjadi pada tanggal ini
			$transaction_count = Transaction::where('created_at', 'LIKE', "%$date%")->count();

			$total_revenue += $revenue;

			$row = [];
			$row['date'] = $date;
			$row['revenue'] = $revenue;
			$row['transaction_count'] = $transaction_count; // Menambahkan jumlah transaksi per tanggal
			$reports[] = $row;
		}

		// Menangani ekspor PDF atau Excel
		if ($exportAs = $request->input('export')) {
			if (!in_array($exportAs, ['xlsx', 'pdf'])) {
				return redirect()->route('reports.revenue');
			}

			if ($exportAs == 'xlsx') {
				\Log::info('Excel export initiated');
				$fileName = 'laporan-penjualan_'. $startDate .'_'. $endDate .'.xlsx';
				try {
					return Excel::download(new RevenueExport($reports, $total_revenue), $fileName);
				} catch (\Exception $e) {
					\Log::error('Error exporting to Excel: ' . $e->getMessage());
					return redirect()->route('reports.revenue')->with('error', 'Terjadi kesalahan saat mengekspor Excel.');
				}
			}

			if ($exportAs == 'pdf') {
				$startDate = $request->input('start');
				$fileName = 'laporan-penjualan_'. $startDate .'_'. $endDate .'.pdf';
				$pdf = PDF::loadView('reports.exports.revenue-pdf', compact('reports','total_revenue','startDate','endDate'));
				return $pdf->download($fileName);
			}
		}

		return view('reports.revenue', compact('reports', 'total_revenue', 'startDate', 'endDate'));
	}

	public function purchase(Request $request)
	{
		$startDate = $request->input('start');
		$endDate = $request->input('end');

		// Redirect if one of the dates is missing
		if ($startDate && !$endDate || !$startDate && $endDate) {
			return redirect('reports/purchase');
		}

		// Validate if the end date is not before the start date
		if ($startDate && $endDate && strtotime($endDate) < strtotime($startDate)) {
			return redirect('reports/purchase');
		}

		// Default date range if not provided
		if (!$startDate && !$endDate) {
			$currentDate = date('Y-m-d');
			$startDate = date('Y-m-01', strtotime($currentDate)); // Start of current month
			$endDate = date('Y-m-t', strtotime($currentDate)); // End of current month
		}

		// Initialize variables
		$reports = [];
		$total_purchase = 0;

		// Loop through each day within the date range
		while (strtotime($startDate) <= strtotime($endDate)) {
			$date = $startDate;
			$startDate = date('Y-m-d', strtotime("+1 day", strtotime($startDate)));

			// Get the total purchase for the current day
			$purchases = Purchase::whereDate('tgl_beli', $date)->get();

			// Only include the report if there are purchases on that day
			if ($purchases->count() > 0) {
				foreach ($purchases as $purchase) {
					$total_purchase += $purchase->total_price;

					$row = [];
					$row['date'] = $purchase->tgl_beli;
					$row['purchase_id'] = $purchase->purchase_id;
					$row['keterangan'] = $purchase->keterangan;
					$row['purchase'] = $purchase->total_price;

					$reports[] = $row; // Add the row to the report
				}
			}
		}

		// Handle export (Excel or PDF)
		if ($exportAs = $request->input('export')) {
			if (!in_array($exportAs, ['xlsx', 'pdf'])) {
				return redirect()->route('reports.purchase');
			}

			if ($exportAs == 'xlsx') {
				$fileName = 'laporan-pembelian_' . $startDate . '_' . $endDate . '.xlsx';
				try {
					return Excel::download(new PurchaseExport($reports, $total_purchase), $fileName);
				} catch (\Exception $e) {
					return redirect()->route('reports.purchase')->with('error', 'Error exporting to Excel.');
				}
			}

			if ($exportAs == 'pdf') {
				$pdf = PDF::loadView('reports.exports.purchase-pdf', compact('reports', 'total_purchase', 'startDate', 'endDate'));
				$fileName = 'laporan-pembelian_' . $startDate . '_' . $endDate . '.pdf';
				return $pdf->download($fileName);
			}
		}

		return view('reports.purchase', compact('reports', 'total_purchase', 'startDate', 'endDate'));
	}

	public function purchase_retur(Request $request)
	{
		$startDate = $request->input('start');
		$endDate = $request->input('end');
	
		// Redirect if one of the dates is missing
		if ($startDate && !$endDate || !$startDate && $endDate) {
			return redirect('reports/purchase_retur');
		}
	
		// Validate if the end date is not before the start date
		if ($startDate && $endDate && strtotime($endDate) < strtotime($startDate)) {
			return redirect('reports/purchase_retur');
		}
	
		// Default date range if not provided
		if (!$startDate && !$endDate) {
			$currentDate = date('Y-m-d');
			$startDate = date('Y-m-01', strtotime($currentDate)); // Start of current month
			$endDate = date('Y-m-t', strtotime($currentDate)); // End of current month
		}
	
		// Initialize variables
		$reports = [];
		$total_purchase_retur = 0;
	
		// Loop through each day within the date range
		while (strtotime($startDate) <= strtotime($endDate)) {
			$date = $startDate;
			$startDate = date('Y-m-d', strtotime("+1 day", strtotime($startDate)));
	
			// Get the total purchase retur for the current day
			$purchasesRetur = PurchaseRetur::whereDate('tgl_retur', $date)->get();
	
			// Only include the report if there are purchases on that day
			if ($purchasesRetur->count() > 0) {
				foreach ($purchasesRetur as $purchaseRetur) {
					$total_purchase_retur += $purchaseRetur->total_price;
	
					$row = [];
					$row['date'] = $purchaseRetur->tgl_retur;
					$row['purchase_retur_id'] = $purchaseRetur->purchase_retur_id;
					$row['keterangan'] = $purchaseRetur->keterangan;
					$row['purchase_retur'] = $purchaseRetur->total_price;
	
					$reports[] = $row; // Add the row to the report
				}
			}
		}
	
		// Handle export (Excel or PDF)
		if ($exportAs = $request->input('export')) {
			if (!in_array($exportAs, ['xlsx', 'pdf'])) {
				return redirect()->route('reports.purchase_retur');
			}
	
			if ($exportAs == 'xlsx') {
				$fileName = 'laporan-retur-pembelian_' . $startDate . '_' . $endDate . '.xlsx';
				try {
					return Excel::download(new PurchaseReturExport($reports, $total_purchase_retur), $fileName);
				} catch (\Exception $e) {
					return redirect()->route('reports.purchase_retur')->with('error', 'Error exporting to Excel.');
				}
			}
	
			if ($exportAs == 'pdf') {
				$pdf = PDF::loadView('reports.exports.purchase_retur-pdf', compact('reports', 'total_purchase_retur', 'startDate', 'endDate'));
				$fileName = 'laporan-retur-pembelian_' . $startDate . '_' . $endDate . '.pdf';
				return $pdf->download($fileName);
			}
		}
	
		return view('reports.purchase_retur', compact('reports', 'total_purchase_retur', 'startDate', 'endDate'));
	}	

}
