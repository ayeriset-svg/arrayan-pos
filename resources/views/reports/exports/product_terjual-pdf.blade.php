<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Penjualan Per Produk</title>
    <style>
        table {
            border-collapse: collapse;
            width: 100%;
        }
        th, td {
            border: 1px solid #dddddd;
            text-align: left;
            padding: 8px;
        }
    </style>
</head>
<body>
    <h1>Laporan Penjualan Per Produk</h1>
    <p><strong>Periode:</strong> {{ $startDate }} - {{ $endDate }}</p> <!-- Menampilkan periode di bawah header -->

    <table>
        <thead>
            <tr>
                <th>Nama Product</th>
                <th>Terjual</th>
                <th class="text-right" style="text-align: right;">Total Penjualan</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($salesReports as $report)
            <tr>
                <td>{{ $report['product']->nama_produk }}</td>
                <td>{{ $report['total_sales'] }}</td>
                <td class="text-right" style="text-align: right;">{{ rupiah($report['total_revenue']) }}</td>
            </tr>
            @endforeach

            @if ($salesReports)
                <tr>
                    <td colspan="2" class="text-left"><strong>Grand Total</strong></td>
                    <td class="text-right" style="text-align: right;"><strong>{{ rupiah($grandTotalRevenue) }}</strong></td>
                </tr>
            @endif
        </tbody>
    </table>
</body>
</html>
