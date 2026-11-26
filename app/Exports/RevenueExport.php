<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class RevenueExport implements FromCollection, WithHeadings, WithMapping
{
    protected $reports;
    protected $totalRevenue;

    public function __construct($reports, $totalRevenue)
    {
        $this->reports = $reports;
        $this->totalRevenue = $totalRevenue;
    }

    public function collection()
    {
        return collect($this->reports);
    }

    public function map($row): array
    {
        return [
            $row['date'], // Tanggal transaksi
            $row['transaction_count'], // Total transaksi
            $row['revenue'], // Total penjualan
        ];
    }

    public function headings(): array
    {
        return ['Date', 'Total Transaksi', 'Total Penjualan']; // Menambahkan kolom untuk Total Transaksi
    }
}
