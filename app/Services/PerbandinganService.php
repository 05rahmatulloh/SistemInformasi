<?php

namespace App\Services;

use App\Exceptions\MlException;
use App\Models\Alternatif;
use App\Models\BatchNilaiSnapshot;
use App\Models\HasilWp;
use App\Models\ModelEvaluation;

/** Prediksi model aktif vs keputusan narasumber vs label WP. Dipakai halaman Uji Banding dan ekspor. */
class PerbandinganService
{
    public function __construct(private MlClient $ml, private ModelTrainingService $trainer) {}

    public function susun(): array
    {
        $aktif = ModelEvaluation::best()->with('batch')->first();
        if (! $aktif) {
            return ['aktif' => null];
        }

        $manual = Alternatif::whereNotNull('status_manual_narasumber')->orderBy('nim')->get(['id', 'nim', 'nama_mahasiswa', 'status_manual_narasumber']);
        $ids = $manual->pluck('id');
        $labelWp = HasilWp::where('batch_perhitungan_id', $aktif->batch_perhitungan_id)->whereIn('alternatif_id', $ids)->pluck('label_kelayakan', 'alternatif_id');

        $snaps = $this->trainer->fiturSnapshots($aktif->batch);
        $nilai = [];
        foreach (BatchNilaiSnapshot::where('batch_perhitungan_id', $aktif->batch_perhitungan_id)->whereIn('alternatif_id', $ids)->get() as $n) {
            $nilai[$n->alternatif_id][$n->kriteria_id] = $n->nilai_skala;
        }

        $items = [];
        $baris = [];
        $dilewati = [];
        foreach ($manual as $a) {
            if (! isset($labelWp[$a->id])) {
                $dilewati[] = $a->nim;

                continue;
            }
            $values = [];
            foreach ($snaps as $s) {
                $values[$s->kriteria->kode_kriteria] = (float) ($nilai[$a->id][$s->kriteria_id] ?? 0);
            }
            $items[] = ['id' => $a->id, 'values' => $values];
            $baris[$a->id] = ['alt' => $a, 'wp' => $labelWp[$a->id], 'manual' => $a->status_manual_narasumber];
        }

        $galat = null;
        $hasil = [];
        if ($items) {
            try {
                foreach ($this->ml->predictBatch($items)['results'] as $r) {
                    $hasil[$r['id']] = $r;
                }
            } catch (MlException $e) {
                $galat = $e->getMessage();
            }
        }

        $n = count($baris);
        $cocokModel = 0;
        $cocokWp = 0;
        foreach ($baris as $id => &$b) {
            $b['prediksi'] = $hasil[$id]['label'] ?? null;
            $b['prob'] = $hasil[$id]['probability'] ?? null;
            $b['cocok_model'] = $b['prediksi'] !== null ? $b['prediksi'] === $b['manual'] : null;
            $b['cocok_wp'] = $b['wp'] === $b['manual'];
            $cocokModel += (int) ($b['cocok_model'] === true);
            $cocokWp += (int) $b['cocok_wp'];
        }
        unset($b);

        return [
            'aktif' => $aktif, 'baris' => $baris, 'n' => $n, 'dilewati' => $dilewati, 'galat' => $galat,
            'persenModel' => ($n && $hasil) ? round($cocokModel / $n * 100, 1) : null,
            'persenWp' => $n ? round($cocokWp / $n * 100, 1) : null,
            'totalManual' => $manual->count(),
        ];
    }
}
