<?php
namespace App\Exports;

use Maatwebsite\Excel\Concerns\{FromArray, WithHeadings};

/** Template kosong: hanya header kolom, agar tidak ada baris contoh yang ikut ter-import. */
class AlternatifTemplateExport implements FromArray, WithHeadings {
    public function array(): array { return []; }
    public function headings(): array {
        return ['nim', 'nama_mahasiswa', 'prodi', 'semester', 'status_manual_narasumber'];
    }
}
