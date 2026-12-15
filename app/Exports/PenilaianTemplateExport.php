<?php

namespace App\Exports;

use App\Support\SelAman;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

/** Template import penilaian: nim + nama (info) + satu kolom per kriteria aktif, baris sudah berisi NIM pelamar. */
class PenilaianTemplateExport implements FromArray, ShouldAutoSize, WithHeadings
{
    public function __construct(private array $kode, private array $pelamar) {}

    public function headings(): array
    {
        return array_merge(['nim', 'nama_mahasiswa'], $this->kode);
    }

    public function array(): array
    {
        return SelAman::baris(array_map(fn ($p) => array_merge([(string) $p['nim'], $p['nama']], array_fill(0, count($this->kode), null)), $this->pelamar));
    }
}
