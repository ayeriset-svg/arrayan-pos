<!DOCTYPE html>
<html>
  	<head>
		<meta charset="utf-8">
		<title>Laporan Penjualan</title>
		<style type="text/css">
			body {
				font-family: Arial, sans-serif;
				margin: 20px;
			}

			h2 {
				text-align: center;
				font-size: 18pt;
			}

			p {
				font-size: 12pt;
				text-align: center;
			}

			table {
				width: 100%;
				border-collapse: collapse;
				margin-top: 20px;
			}

			table tr td,
			table tr th {
				font-size: 10pt;
				padding: 8px;
				text-align: center;
			}

			table tr:nth-child(even) {
				background-color: #f2f2f2;
			}

			table th, td {
  				border: 1px solid #ddd;
			}

			table th {
				background-color: #003366;
				color: white;
				border-top: 2px solid #ddd;
				border-bottom: 2px solid #ddd;
			}

			table td {
				border-bottom: 1px solid #ddd;
			}

			.total-row td {
				font-weight: bold;
			}

			/* Styling untuk nilai rupiah agar rata kiri */
			.left-align {
				text-align: left;
			}

			@page {
				margin: 20mm;
			}
		</style>
	</head>
  	<body>
		<h2>Laporan Penjualan</h2>
		<hr>
		<p>Periode: {{ $startDate }} - {{ $endDate }}</p>

		<table class="table table-bordered table-striped">
            <thead class="thead-dark">
                <tr>
                    <th>No</th>
                    <th>Date</th>
                    <th>Total Transaksi</th> <!-- Menambahkan kolom Total Transaksi -->
                    <th class="text-right" style="text-align: right;">Total Penjualan</th> <!-- Kolom Total Penjualan -->
                </tr>
            </thead>
            <tbody>
                @forelse ($reports as $report)
                    <tr>    
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $report['date'] }}</td>
                        <td>{{ $report['transaction_count'] }} transaksi</td> <!-- Menampilkan jumlah transaksi -->
                        <td class="text-right" style="text-align: right;">{{ rupiah($report['revenue']) }}</td> <!-- Total Penjualan -->
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" style="text-align: center;">Data Penjualan Kosong</td> <!-- Memperbaiki jumlah kolom -->
                    </tr>
                @endforelse

                @if ($reports)
                    <tr class="total-row">
                        <td colspan="3" style="text-align: left;"><strong>Total Penjualan</strong></td>
                        <td class="text-right" style="text-align: right;"><strong>{{ rupiah($total_revenue) }}</strong></td>
                    </tr>
                @endif
            </tbody>
        </table>
 	</body>
</html>
