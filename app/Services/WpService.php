<?php
namespace App\Services;

use App\Models\{Alternatif, BatchKriteriaSnapshot, BatchNilaiSnapshot, BatchPerhitungan, HasilWp, Kriteria, User};
use Illuminate\Support\Facades\DB;

/**
 * Weighted Product:
 *   Wj = wj / Σwj          (pangkat +Wj untuk benefit, -Wj untuk cost)
 *   Si = Π (Xij ^ pangkat_j)
 *   Vi = Si / ΣS
 * hitung() murni (tanpa database) supaya mudah diuji dan dicocokkan dengan hitungan manual.
 */
class WpService {
    /** NIM pelamar yang dilewati karena nilainya belum lengkap (diisi oleh susunInput). */
    public array $dilewati = [];

    /**
     * @param array $kriterias [['id','kode','nama','jenis','bobot'], ...]
     * @param array $alternatifs [['id','nim','nama','x'=>[kriteriaId=>nilai]], ...]
     */
    public function hitung(array $kriterias, array $alternatifs): array {
        if (! $kriterias) throw new \InvalidArgumentException('Belum ada kriteria aktif.');
        if (! $alternatifs) throw new \InvalidArgumentException('Tidak ada pelamar untuk dihitung.');

        $totalBobot = array_sum(array_column($kriterias, 'bobot'));
        if ($totalBobot <= 0) throw new \InvalidArgumentException('Total bobot harus lebih dari 0.');

        $kri = [];
        foreach ($kriterias as $k) {
            if ($k['bobot'] <= 0) throw new \InvalidArgumentException("Bobot {$k['kode']} harus lebih dari 0.");
            $W = $k['bobot'] / $totalBobot;
            $kri[] = $k + ['W' => $W, 'pangkat' => $k['jenis'] === 'cost' ? -$W : $W];
        }

        $rows = [];
        $totalS = 0.0;
        foreach ($alternatifs as $a) {
            $S = 1.0;
            $faktor = [];
            foreach ($kri as $k) {
                $x = $a['x'][$k['id']] ?? null;
                if ($x === null || (float) $x <= 0) {
                    throw new \InvalidArgumentException("Nilai {$k['kode']} milik {$a['nim']} harus ada dan lebih dari 0.");
                }
                $faktor[$k['id']] = (float) $x ** $k['pangkat'];
                $S *= $faktor[$k['id']];
            }
            $rows[] = $a + ['faktor' => $faktor, 'S' => $S];
            $totalS += $S;
        }

        foreach ($rows as &$r) $r['V'] = $r['S'] / $totalS;
        unset($r);

        // Peringkat kompetisi (1,2,2,4): V sama (12 desimal) berbagi peringkat; urutan stabil lewat NIM.
        $urut = $rows;
        usort($urut, function ($p, $q) {
            $c = round($q['V'], 12) <=> round($p['V'], 12);
            return $c ?: strcmp($p['nim'], $q['nim']);
        });
        $rank = [];
        $prev = null; $prevRank = 0;
        foreach ($urut as $i => $r) {
            $v = round($r['V'], 12);
            $prevRank = ($prev !== null && $v === $prev) ? $prevRank : $i + 1;
            $rank[$r['id']] = $prevRank;
            $prev = $v;
        }
        foreach ($rows as &$r) $r['peringkat'] = $rank[$r['id']];
        unset($r);

        return ['kriterias' => $kri, 'alternatifs' => $rows, 'totalS' => $totalS];
    }

    /** Siapkan input dari database. Hanya pelamar dengan nilai lengkap untuk SEMUA kriteria aktif. */
    public function susunInput(?array $alternatifIds = null, ?array $bobotOverride = null): array {
        $kriterias = Kriteria::aktif()->get();
        if ($kriterias->isEmpty()) throw new \DomainException('Belum ada kriteria aktif.');
        $ids = $kriterias->pluck('id')->all();

        $kri = $kriterias->map(fn ($k) => [
            'id' => $k->id, 'kode' => $k->kode_kriteria, 'nama' => $k->nama_kriteria, 'jenis' => $k->jenis,
            'bobot' => (float) ($bobotOverride[$k->id] ?? $k->bobot),
        ])->all();

        $this->dilewati = [];
        $alts = [];
        $query = Alternatif::with('penilaians.skala')->orderBy('nim'); // eager loading: tanpa N+1
        if ($alternatifIds !== null) $query->whereIn('id', $alternatifIds);

        foreach ($query->get() as $a) {
            $x = [];
            foreach ($a->penilaians as $p) {
                if (in_array($p->kriteria_id, $ids, true)) $x[$p->kriteria_id] = (float) $p->skala->nilai_skala;
            }
            if (count($x) < count($ids)) { $this->dilewati[] = $a->nim; continue; }
            $alts[] = ['id' => $a->id, 'nim' => $a->nim, 'nama' => $a->nama_mahasiswa, 'x' => $x];
        }
        return [$kri, $alts];
    }

    /**
     * Hitung semua pelamar lengkap, tentukan label, simpan batch + snapshot.
     * $opsi: ['mode'=>'persentil','persen_layak'=>30,'persen_dipertimbangkan'=>30]
     *     atau ['mode'=>'manual','threshold_layak'=>0.02,'threshold_dipertimbangkan'=>0.015|null]
     * persen_dipertimbangkan = 0 / threshold_dipertimbangkan null  =>  mode 2 kelas (Layak / Tidak Layak).
     */
    public function jalankan(User $user, string $namaBatch, array $opsi): BatchPerhitungan {
        [$kri, $alts] = $this->susunInput();
        if (count($alts) < 2) throw new \DomainException('Minimal 2 pelamar dengan nilai lengkap untuk dihitung.');

        $hasil = $this->hitung($kri, $alts);
        $ranking = collect($hasil['alternatifs'])->sortBy('peringkat')->values()->all();
        [$thrL, $thrD] = $this->tentukanThreshold($ranking, $opsi);

        return DB::transaction(function () use ($user, $namaBatch, $hasil, $thrL, $thrD) {
            $batch = BatchPerhitungan::create([
                'nama_batch' => $namaBatch, 'threshold_layak' => $thrL,
                'threshold_dipertimbangkan' => $thrD, 'dibuat_oleh' => $user->id,
            ]);

            BatchKriteriaSnapshot::insert(array_map(fn ($k) => [
                'batch_perhitungan_id' => $batch->id, 'kriteria_id' => $k['id'],
                'bobot' => $k['bobot'], 'jenis' => $k['jenis'],
            ], $hasil['kriterias']));

            $nilai = [];
            $rows = [];
            $now = now();
            foreach ($hasil['alternatifs'] as $a) {
                foreach ($a['x'] as $kid => $x) {
                    $nilai[] = ['batch_perhitungan_id' => $batch->id, 'alternatif_id' => $a['id'], 'kriteria_id' => $kid, 'nilai_skala' => $x];
                }
                $rows[] = [
                    'batch_perhitungan_id' => $batch->id, 'alternatif_id' => $a['id'],
                    'vektor_s' => number_format($a['S'], 12, '.', ''),
                    'vektor_v' => number_format($a['V'], 12, '.', ''),
                    'peringkat' => $a['peringkat'],
                    'label_kelayakan' => $this->label($a['V'], $thrL, $thrD),
                    'created_at' => $now, 'updated_at' => $now,
                ];
            }
            foreach (array_chunk($nilai, 500) as $c) BatchNilaiSnapshot::insert($c);
            foreach (array_chunk($rows, 500) as $c) HasilWp::insert($c);
            return $batch;
        });
    }

    /** Rekonstruksi langkah perhitungan batch dari snapshot (bobot & nilai saat dihitung). */
    public function detail(BatchPerhitungan $batch): array {
        $snaps = $batch->snapshots()->with('kriteria:id,kode_kriteria,nama_kriteria,urutan')->get()->all();
        usort($snaps, fn ($a, $b) => [$a->kriteria->urutan, $a->kriteria_id] <=> [$b->kriteria->urutan, $b->kriteria_id]);
        $kri = array_map(fn ($s) => [
            'id' => $s->kriteria_id, 'kode' => $s->kriteria->kode_kriteria, 'nama' => $s->kriteria->nama_kriteria,
            'jenis' => $s->jenis, 'bobot' => (float) $s->bobot,
        ], $snaps);

        $nilai = BatchNilaiSnapshot::where('batch_perhitungan_id', $batch->id)->get()->groupBy('alternatif_id');
        $hasil = $batch->hasil()->with('alternatif:id,nim,nama_mahasiswa')->get();

        $alts = [];
        foreach ($hasil->sortBy(fn ($h) => $h->alternatif->nim) as $h) {
            $alts[] = [
                'id' => $h->alternatif_id, 'nim' => $h->alternatif->nim, 'nama' => $h->alternatif->nama_mahasiswa,
                'x' => $nilai[$h->alternatif_id]->pluck('nilai_skala', 'kriteria_id')->map(fn ($v) => (float) $v)->all(),
            ];
        }

        $d = $this->hitung($kri, $alts);
        $stored = $hasil->keyBy('alternatif_id');
        foreach ($d['alternatifs'] as &$r) {   // tampilkan nilai yang tersimpan (sumber kebenaran batch)
            $h = $stored[$r['id']];
            $r['S'] = (float) $h->vektor_s; $r['V'] = (float) $h->vektor_v;
            $r['peringkat'] = $h->peringkat; $r['label'] = $h->label_kelayakan;
        }
        unset($r);
        $d['totalS'] = array_sum(array_column($d['alternatifs'], 'S'));
        return $d;
    }

    public function label(float $v, float $thrL, ?float $thrD): string {
        if ($v >= $thrL) return 'Layak';
        if ($thrD !== null && $v >= $thrD) return 'Dipertimbangkan';
        return 'Tidak Layak';
    }

    private function tentukanThreshold(array $ranking, array $opsi): array {
        // dibulatkan KE BAWAH ke 6 desimal (kolom DECIMAL(8,6)) agar pelamar di batas tetap lolos
        $lantai = fn (float $v) => floor($v * 1e6 - 1e-7) / 1e6;
        $n = count($ranking);

        if (($opsi['mode'] ?? 'persentil') === 'manual') {
            $l = $lantai((float) ($opsi['threshold_layak'] ?? 0));
            $dRaw = $opsi['threshold_dipertimbangkan'] ?? null;
            $d = ($dRaw === null || $dRaw === '') ? null : $lantai((float) $dRaw);
            if ($l <= 0) throw new \DomainException('Threshold Layak harus lebih dari 0.');
            if ($d !== null && ($d <= 0 || $d >= $l)) throw new \DomainException('Threshold Dipertimbangkan harus > 0 dan lebih kecil dari threshold Layak.');
            return [$l, $d];
        }

        $pl = (int) ($opsi['persen_layak'] ?? 0);
        $pd = (int) ($opsi['persen_dipertimbangkan'] ?? 0);
        if ($pl < 1 || $pd < 0 || $pl + $pd >= 100) {
            throw new \DomainException('Persentase tidak valid: Layak minimal 1%, dan Layak + Dipertimbangkan harus kurang dari 100%.');
        }
        $k1 = max(1, (int) ceil($n * $pl / 100));
        $thrL = $lantai($ranking[$k1 - 1]['V']);
        $thrD = null;
        if ($pd > 0) {
            $k2 = min($n - 1, max($k1, (int) ceil($n * ($pl + $pd) / 100)));
            $thrD = $lantai($ranking[$k2 - 1]['V']);
        }
        return [$thrL, $thrD];
    }
}
