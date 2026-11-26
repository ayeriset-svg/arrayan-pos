<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class PurchaseExport implements FromCollection, WithHeadings, WithMapping
{
    protected $reports;
    protected $totalPurchase;

    public function __construct($reports, $totalPurchase)
    {
        $this->reports = $reports;
        $this->totalPurchase = $totalPurchase;
    }

    public function collection()
    {
        return collect($this->reports);
    }

    public function map($row): array
    {
        return [
            $row['date'], // Tanggal pembelian
            $row['purchase_id'], // ID Beli
            $row['keterangan'], // Keterangan
            $row['purchase'], // Total Pembelian
        ];
    }

    public function headings(): array
    {
        return ['Tanggal', 'ID Beli', 'Keterangan', 'Total Pembelian']; // Menambahkan kolom untuk ID Beli, Keterangan, dan Total Pembelian
    }
}
