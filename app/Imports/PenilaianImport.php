<?php

namespace App\Imports;

use App\Models\Alternatif;
use App\Models\Kriteria;
use App\Models\Penilaian;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

/**
 * Kolom: nim + satu kolom per kriteria aktif (judul = kode kriteria, isi = NILAI SKALA, mis. 4).
 * Semua-atau-tidak: satu baris salah membatalkan seluruh import.
 */
class PenilaianImport implements ToCollection, WithHeadingRow
{
    public int $dibuat = 0;

    public int $diperbarui = 0;

    /** @var string[] */
    public array $errors = [];

    public function __construct(private User $user) {}

    public function collection(Collection $rows): void
    {
        $kriterias = Kriteria::aktif()->with('skalaPenilaians')->get();
        if ($kriterias->isEmpty()) {
            $this->errors[] = 'Belum ada kriteria aktif.';

            return;
        }
        if ($rows->isEmpty()) {
            $this->errors[] = 'File tidak berisi data.';

            return;
        }

        $kolom = [];
        foreach ($kriterias as $k) {
            $kolom[$k->id] = Str::slug($k->kode_kriteria, '_');
        }   // sama dengan pemformat judul Maatwebsite
        $header = array_keys($rows->first()->toArray());
        $hilang = [];
        foreach ($kriterias as $k) {
            if (! in_array($kolom[$k->id], $header, true)) {
                $hilang[] = $k->kode_kriteria;
            }
        }
        if (! in_array('nim', $header, true)) {
            $hilang[] = 'nim';
        }
        if ($hilang) {
            $this->errors[] = 'Kolom tidak ditemukan: '.implode(', ', $hilang).'. Unduh template untuk format yang benar.';

            return;
        }

        $idPelamar = Alternatif::pluck('id', 'nim');
        $valid = [];
        $terlihat = [];

        foreach ($rows as $i => $row) {
            $row = $row->toArray();
            $baris = $i + 2;
            if (collect($row)->filter(fn ($v) => $v !== null && trim((string) $v) !== '')->isEmpty()) {
                continue;
            }

            $nim = $this->teks($row['nim'] ?? null);
            if ($nim === null) {
                $this->errors[] = "Baris $baris: NIM kosong.";

                continue;
            }
            $altId = $idPelamar[$nim] ?? null;
            if (! $altId) {
                $this->errors[] = "Baris $baris: NIM $nim tidak ditemukan di Data Pelamar.";

                continue;
            }
            if (isset($terlihat[$nim])) {
                $this->errors[] = "Baris $baris: NIM $nim duplikat dengan baris {$terlihat[$nim]}.";

                continue;
            }
            $terlihat[$nim] = $baris;

            foreach ($kriterias as $k) {
                $mentah = $row[$kolom[$k->id]] ?? null;
                if ($mentah === null || trim((string) $mentah) === '') {
                    $this->errors[] = "Baris $baris: nilai {$k->kode_kriteria} kosong.";

                    continue;
                }
                $mentah = str_replace(',', '.', trim((string) $mentah));
                if (! is_numeric($mentah)) {
                    $this->errors[] = "Baris $baris: nilai {$k->kode_kriteria} '$mentah' bukan angka.";

                    continue;
                }
                $skala = $k->skalaPenilaians->first(fn ($s) => abs($s->nilai_skala - (float) $mentah) < 0.005);
                if (! $skala) {
                    $pilihan = $k->skalaPenilaians->map(fn ($s) => $s->nilai_skala + 0)->implode(', ');
                    $this->errors[] = "Baris $baris: nilai $mentah tidak ada pada skala {$k->kode_kriteria} (pilihan: $pilihan).";

                    continue;
                }
                $valid[] = [$altId, $k->id, $skala->id];
            }
        }

        if (! $valid && ! $this->errors) {
            $this->errors[] = 'File tidak berisi data.';
        }
        if ($this->errors) {
            return;
        }

        DB::transaction(function () use ($valid) {
            foreach ($valid as [$altId, $kid, $skalaId]) {
                $p = Penilaian::updateOrCreate(['alternatif_id' => $altId, 'kriteria_id' => $kid],
                    ['skala_penilaian_id' => $skalaId, 'penilai_id' => $this->user->id]);
                $p->wasRecentlyCreated ? $this->dibuat++ : $this->diperbarui++;
            }
        });
    }

    private function teks(mixed $v): ?string
    {
        if ($v === null) {
            return null;
        }
        if (is_float($v) || is_int($v)) {
            return sprintf('%.0f', $v);
        }
        $v = trim((string) $v);

        return $v === '' ? null : $v;
    }
}
