<?php

namespace App\Exports;

use App\Support\SelAman;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomCsvSettings;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class SheetArray implements Export, FromArray, ShouldAutoSize, WithCustomCsvSettings, WithHeadings, WithStyles, WithTitle
{
    public function __construct(private string $judul, private array $headings, private array $rows) {}

    public function array(): array
    {
        return SelAman::baris($this->rows);
    }

    public function headings(): array
    {
        return $this->headings;
    }

    public function title(): string
    {
        return SelAman::judulSheet($this->judul);
    }

    public function styles(Worksheet $sheet): array
    {
        return [1 => ['font' => ['bold' => true]]];
    }

    /** Titik koma + BOM supaya terbuka rapi di Excel berlokal Indonesia. */
    public function getCsvSettings(): array
    {
        return ['delimiter' => ';', 'use_bom' => true];
    }
}
