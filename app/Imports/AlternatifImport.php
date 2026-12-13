<?php
namespace App\Imports;

use App\Models\Alternatif;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Concerns\{ToCollection, WithHeadingRow};

/**
 * Import semua-atau-tidak-sama-sekali: seluruh baris divalidasi dulu;
 * jika ada satu saja yang salah, tidak ada data yang tersimpan dan daftar kesalahan ditampilkan.
 * NIM yang sudah ada akan DIPERBARUI (bukan duplikat).
 */
class AlternatifImport implements ToCollection, WithHeadingRow {
    public int $created = 0;
    public int $updated = 0;
    /** @var string[] */
    public array $errors = [];

    private const STATUS = ['layak' => 'Layak', 'dipertimbangkan' => 'Dipertimbangkan', 'tidak layak' => 'Tidak Layak'];

    public function collection(Collection $rows): void {
        $valid = [];
        $seen = [];

        foreach ($rows as $i => $row) {
            $row = $row->toArray();
            $baris = $i + 2; // baris 1 = header

            if (collect($row)->filter(fn ($v) => $v !== null && trim((string) $v) !== '')->isEmpty()) continue;

            $data = [
                'nim'            => $this->teks($row['nim'] ?? null),
                'nama_mahasiswa' => $this->teks($row['nama_mahasiswa'] ?? $row['nama'] ?? null),
                'prodi'          => $this->teks($row['prodi'] ?? null),
                'semester'       => $row['semester'] ?? null,
                'status_manual_narasumber' => $this->status($row['status_manual_narasumber'] ?? $row['status_manual'] ?? null),
            ];

            $v = Validator::make($data, [
                'nim'            => ['required', 'string', 'max:20'],
                'nama_mahasiswa' => ['required', 'string', 'max:120'],
                'prodi'          => ['required', 'string', 'max:100'],
                'semester'       => ['required', 'numeric', 'between:1,14'],
                'status_manual_narasumber' => ['nullable', 'in:Layak,Dipertimbangkan,Tidak Layak'],
            ], [], [
                'nim' => 'NIM', 'nama_mahasiswa' => 'nama_mahasiswa', 'prodi' => 'prodi',
                'semester' => 'semester', 'status_manual_narasumber' => 'status_manual_narasumber',
            ]);

            if ($v->fails()) {
                foreach ($v->errors()->all() as $msg) $this->errors[] = "Baris $baris: $msg";
                continue;
            }
            if (isset($seen[$data['nim']])) {
                $this->errors[] = "Baris $baris: NIM {$data['nim']} duplikat dengan baris {$seen[$data['nim']]} di file yang sama.";
                continue;
            }
            $seen[$data['nim']] = $baris;
            $data['semester'] = (int) $data['semester'];
            $valid[] = $data;
        }

        if (empty($valid) && empty($this->errors)) {
            $this->errors[] = 'File tidak berisi data. Pastikan baris pertama adalah header: nim, nama_mahasiswa, prodi, semester.';
        }
        if ($this->errors) return;

        DB::transaction(function () use ($valid) {
            foreach ($valid as $d) {
                $a = Alternatif::updateOrCreate(['nim' => $d['nim']], $d);
                $a->wasRecentlyCreated ? $this->created++ : $this->updated++;
            }
        });
    }

    /** Excel sering menyimpan NIM sebagai angka (mis. 240605110042.0 atau 2.40605E+11). */
    private function teks(mixed $v): ?string {
        if ($v === null) return null;
        if (is_float($v) || is_int($v)) return sprintf('%.0f', $v);
        $v = trim((string) $v);
        return $v === '' ? null : $v;
    }

    private function status(mixed $v): ?string {
        $v = strtolower(trim((string) $v));
        if ($v === '') return null;
        return self::STATUS[$v] ?? (string) $v; // nilai tak dikenal dibiarkan agar gagal validasi
    }
}
