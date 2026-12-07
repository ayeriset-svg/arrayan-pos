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
    /**
     * Periode laporan dari ?start=&end= (format Y-m-d).
     * - hanya salah satu diisi / end < start -> null (redirect ke halaman tanpa filter)
     * - keduanya kosong -> bulan berjalan
     */
    private function resolvePeriod(Request $request)
    {
        $startDate = $request->input('start');
        $endDate = $request->input('end');

        if (($startDate && !$endDate) || (!$startDate && $endDate)) {
            return null;
        }

        if ($startDate && $endDate) {
            if (strtotime($endDate) < strtotime($startDate)) {
                return null;
            }
            return [$startDate, $endDate];
        }

        return [date('Y-m-01'), date('Y-m-t')];
    }

    public function revenue(Request $request)
    {
        $period = $this->resolvePeriod($request);
        if (!$period) {
            return redirect('reports/revenue');
        }
        [$startDate, $endDate] = $period;

        // Hanya tanggal yang ada transaksi penjualannya (1 query, dikelompokkan per tanggal)
        $rows = Transaction::selectRaw('DATE(created_at) AS tgl, COUNT(*) AS jumlah, SUM(total_price) AS total')
            ->whereDate('created_at', '>=', $startDate)
            ->whereDate('created_at', '<=', $endDate)
            ->groupBy('tgl')
            ->orderBy('tgl')
            ->get();

        $reports = [];
        $total_revenue = 0;
        foreach ($rows as $row) {
            $total_revenue += $row->total;
            $reports[] = [
                'date' => $row->tgl,
                'revenue' => (float) $row->total,
                'transaction_count' => (int) $row->jumlah,
            ];
        }

        if ($exportAs = $request->input('export')) {
            if (!in_array($exportAs, ['xlsx', 'pdf'])) {
                return redirect()->route('reports.revenue');
            }

            $fileName = 'laporan-penjualan_' . $startDate . '_' . $endDate . '.' . $exportAs;

            if ($exportAs == 'xlsx') {
                try {
                    return Excel::download(new RevenueExport($reports, $total_revenue), $fileName);
                } catch (\Exception $e) {
                    \Log::error('Error exporting to Excel: ' . $e->getMessage());
                    return redirect()->route('reports.revenue')->with('error', 'Terjadi kesalahan saat mengekspor Excel.');
                }
            }

            $pdf = PDF::loadView('reports.exports.revenue-pdf', compact('reports', 'total_revenue', 'startDate', 'endDate'));
            return $pdf->download($fileName);
        }

        return view('reports.revenue', compact('reports', 'total_revenue', 'startDate', 'endDate'));
    }

    public function purchase(Request $request)
    {
        $period = $this->resolvePeriod($request);
        if (!$period) {
            return redirect('reports/purchase');
        }
        [$startDate, $endDate] = $period;

        // Hanya tanggal yang ada pembeliannya
        $purchases = Purchase::whereDate('tgl_beli', '>=', $startDate)
            ->whereDate('tgl_beli', '<=', $endDate)
            ->orderBy('tgl_beli')
            ->orderBy('id')
            ->get();

        $reports = [];
        $total_purchase = 0;
        foreach ($purchases as $purchase) {
            $total_purchase += $purchase->total_price;
            $reports[] = [
                'date' => $purchase->tgl_beli,
                'purchase_id' => $purchase->purchase_id,
                'keterangan' => $purchase->keterangan,
                'purchase' => $purchase->total_price,
            ];
        }

        if ($exportAs = $request->input('export')) {
            if (!in_array($exportAs, ['xlsx', 'pdf'])) {
                return redirect()->route('reports.purchase');
            }

            $fileName = 'laporan-pembelian_' . $startDate . '_' . $endDate . '.' . $exportAs;

            if ($exportAs == 'xlsx') {
                try {
                    return Excel::download(new PurchaseExport($reports, $total_purchase), $fileName);
                } catch (\Exception $e) {
                    return redirect()->route('reports.purchase')->with('error', 'Error exporting to Excel.');
                }
            }

            $pdf = PDF::loadView('reports.exports.purchase-pdf', compact('reports', 'total_purchase', 'startDate', 'endDate'));
            return $pdf->download($fileName);
        }

        return view('reports.purchase', compact('reports', 'total_purchase', 'startDate', 'endDate'));
    }

    public function purchase_retur(Request $request)
    {
        $period = $this->resolvePeriod($request);
        if (!$period) {
            return redirect('reports/purchase_retur');
        }
        [$startDate, $endDate] = $period;

        // Hanya tanggal yang ada retur pembeliannya
        $returs = PurchaseRetur::whereDate('tgl_retur', '>=', $startDate)
            ->whereDate('tgl_retur', '<=', $endDate)
            ->orderBy('tgl_retur')
            ->orderBy('id')
            ->get();

        $reports = [];
        $total_purchase_retur = 0;
        foreach ($returs as $purchaseRetur) {
            $total_purchase_retur += $purchaseRetur->total_price;
            $reports[] = [
                'date' => $purchaseRetur->tgl_retur,
                'purchase_retur_id' => $purchaseRetur->purchase_retur_id,
                'keterangan' => $purchaseRetur->keterangan,
                'purchase_retur' => $purchaseRetur->total_price,
            ];
        }

        if ($exportAs = $request->input('export')) {
            if (!in_array($exportAs, ['xlsx', 'pdf'])) {
                return redirect()->route('reports.purchase_retur');
            }

            $fileName = 'laporan-retur-pembelian_' . $startDate . '_' . $endDate . '.' . $exportAs;

            if ($exportAs == 'xlsx') {
                try {
                    return Excel::download(new PurchaseReturExport($reports, $total_purchase_retur), $fileName);
                } catch (\Exception $e) {
                    return redirect()->route('reports.purchase_retur')->with('error', 'Error exporting to Excel.');
                }
            }

            $pdf = PDF::loadView('reports.exports.purchase_retur-pdf', compact('reports', 'total_purchase_retur', 'startDate', 'endDate'));
            return $pdf->download($fileName);
        }

        return view('reports.purchase_retur', compact('reports', 'total_purchase_retur', 'startDate', 'endDate'));
    }
}
