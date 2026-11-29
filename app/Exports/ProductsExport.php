<?php

namespace App\Exports;

use App\Models\Product;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ProductsExport implements FromCollection, WithHeadings, WithMapping, WithStyles, ShouldAutoSize
{
    protected $no = 0;

    public function collection()
    {
        return Product::orderBy('id', 'asc')->get();
    }

    public function headings(): array
    {
        return [
            'No',
            'Nama Barang',
            'Harga',
            'Stok',
            'Status',
            'Deskripsi',
            'Tanggal Dibuat',
        ];
    }

    public function map($product): array
    {
        $this->no++;

        if ($product->stok == 0) {
            $status = 'Habis';
        } elseif ($product->stok <= 5) {
            $status = 'Hampir Habis';
        } else {
            $status = 'Tersedia';
        }

        return [
            $this->no,
            $product->nama_barang,
            'Rp ' . number_format($product->harga, 0, ',', '.'),
            $product->stok,
            $status,
            $product->deskripsi,
            $product->created_at->format('d/m/Y H:i'),
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '3B82F6']
                ],
                'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
            ],
        ];
    }
}
