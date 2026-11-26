<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class PurchaseReturExport implements FromCollection, WithHeadings, WithMapping
{
    protected $reports;
    protected $totalRetur;

    // Menambahkan parameter untuk total retur
    public function __construct($reports, $totalRetur)
    {
        $this->reports = $reports;
        $this->totalRetur = $totalRetur;
    }

    // Menyediakan data yang akan diekspor
    public function collection()
    {
        return collect($this->reports);
    }

    // Mapping data setiap baris untuk disesuaikan dengan format
    public function map($row): array
    {
        return [
            $row['date'],                 // Tanggal retur
            $row['purchase_retur_id'],    // ID Retur
            $row['keterangan'],           // Keterangan retur
            $row['purchase_retur'],       // Total Retur
        ];
    }

    // Menyediakan heading untuk setiap kolom
    public function headings(): array
    {
        return ['Tanggal', 'ID Retur', 'Keterangan', 'Total Retur'];  // Menambahkan heading untuk ID Retur, Keterangan, dan Total Retur
    }
}
