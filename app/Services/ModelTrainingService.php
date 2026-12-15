<?php
<<<<<<< HEAD

namespace App\Services;

use App\Exceptions\MlException;
use App\Models\BatchNilaiSnapshot;
use App\Models\BatchPerhitungan;
use App\Models\ModelEvaluation;
use App\Models\ModelEvaluationClass;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ModelTrainingService
{
    public function __construct(private MlClient $ml) {}

    /** Kriteria (snapshot) pada batch, urut seperti saat pelatihan: ini adalah daftar FITUR model. */
    public function fiturSnapshots(BatchPerhitungan $batch): array
    {
        $snaps = $batch->snapshots()->with('kriteria:id,kode_kriteria,nama_kriteria,urutan')->get()->all();
        usort($snaps, fn ($a, $b) => [$a->kriteria->urutan, $a->kriteria_id] <=> [$b->kriteria->urutan, $b->kriteria_id]);

=======
namespace App\Services;

use App\Exceptions\MlException;
use App\Models\{BatchNilaiSnapshot, BatchPerhitungan, ModelEvaluation, ModelEvaluationClass, User};
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ModelTrainingService {
    public function __construct(private MlClient $ml) {}

    /** Kriteria (snapshot) pada batch, urut seperti saat pelatihan: ini adalah daftar FITUR model. */
    public function fiturSnapshots(BatchPerhitungan $batch): array {
        $snaps = $batch->snapshots()->with('kriteria:id,kode_kriteria,nama_kriteria,urutan')->get()->all();
        usort($snaps, fn ($a, $b) => [$a->kriteria->urutan, $a->kriteria_id] <=> [$b->kriteria->urutan, $b->kriteria_id]);
>>>>>>> 3910dc400275012fe524aad2fa49704b501341b1
        return $snaps;
    }

    /** @return array{0:string[],1:array[]} [nama fitur, records] */
<<<<<<< HEAD
    public function dataset(BatchPerhitungan $batch): array
    {
=======
    public function dataset(BatchPerhitungan $batch): array {
>>>>>>> 3910dc400275012fe524aad2fa49704b501341b1
        $snaps = $this->fiturSnapshots($batch);
        $fitur = array_map(fn ($s) => $s->kriteria->kode_kriteria, $snaps);
        foreach ($fitur as $f) {
            if (in_array(strtolower($f), ['id', 'label'], true)) {
                throw new MlException("Kode kriteria '$f' tidak boleh dipakai karena bentrok dengan kolom 'id'/'label'. Ubah kodenya (mis. C1).", 'fitur_tidak_valid', 422);
            }
        }

        $nilai = [];
        foreach (BatchNilaiSnapshot::where('batch_perhitungan_id', $batch->id)->get() as $n) {
            $nilai[$n->alternatif_id][$n->kriteria_id] = $n->nilai_skala;
        }

        $records = [];
        foreach ($batch->hasil()->get(['alternatif_id', 'label_kelayakan']) as $h) {
            $row = ['id' => $h->alternatif_id];
<<<<<<< HEAD
            foreach ($snaps as $s) {
                $row[$s->kriteria->kode_kriteria] = (float) ($nilai[$h->alternatif_id][$s->kriteria_id] ?? 0);
            }
            $row['label'] = $h->label_kelayakan;
            $records[] = $row;
        }

=======
            foreach ($snaps as $s) $row[$s->kriteria->kode_kriteria] = (float) ($nilai[$h->alternatif_id][$s->kriteria_id] ?? 0);
            $row['label'] = $h->label_kelayakan;
            $records[] = $row;
        }
>>>>>>> 3910dc400275012fe524aad2fa49704b501341b1
        return [$fitur, $records];
    }

    /**
<<<<<<< HEAD
     * @param  string  $split  '70:30' | '80:20' | 'keduanya'
     * @return array{run_id:string,evaluations:ModelEvaluation[],peringatan:string[]}
     */
    public function latih(User $user, BatchPerhitungan $batch, string $split, int $randomState): array
    {
=======
     * @param string $split '70:30' | '80:20' | 'keduanya'
     * @return array{run_id:string,evaluations:ModelEvaluation[],peringatan:string[]}
     */
    public function latih(User $user, BatchPerhitungan $batch, string $split, int $randomState): array {
>>>>>>> 3910dc400275012fe524aad2fa49704b501341b1
        [$fitur, $records] = $this->dataset($batch);
        $min = (int) config('ml.min_records');
        if (count($records) < $min) {
            throw new MlException('Batch ini hanya berisi '.count($records)." pelamar; minimal $min diperlukan untuk melatih model.", 'data_kurang', 422);
        }

        $payload = fn (string $s, bool $deploy) => [
            'features' => $fitur, 'split_ratio' => $s, 'random_state' => $randomState, 'deploy' => $deploy, 'records' => $records,
        ];

        $splits = $split === 'keduanya' ? ['70:30', '80:20'] : [$split];
        if (count($splits) === 1) {
            $hasil = [$this->ml->train($payload($splits[0], true))];
            $deployIdx = 0;
        } else {
            // Latih kedua split tanpa menyimpan, pilih yang terbaik, lalu latih ulang pemenangnya dengan deploy
            // (random_state sama -> hasil identik, jadi aman).
            $hasil = array_map(fn ($s) => $this->ml->train($payload($s, false)), $splits);
            $deployIdx = $this->indeksTerbaik($hasil);
            $hasil[$deployIdx] = $this->ml->train($payload($splits[$deployIdx], true));
        }

        $runId = (string) Str::uuid();
        $evals = [];
        $peringatan = [];

        DB::transaction(function () use ($hasil, $deployIdx, $user, $batch, $runId, &$evals, &$peringatan) {
<<<<<<< HEAD
            if ($hasil[$deployIdx]['deployed'] ?? false) {
                ModelEvaluation::where('is_best', true)->update(['is_best' => false]);
            }

            foreach ($hasil as $i => $r) {
                foreach ($r['warnings'] ?? [] as $w) {
                    $peringatan[] = "[{$r['split_ratio']}] $w";
                }
=======
            if ($hasil[$deployIdx]['deployed'] ?? false) ModelEvaluation::where('is_best', true)->update(['is_best' => false]);

            foreach ($hasil as $i => $r) {
                foreach ($r['warnings'] ?? [] as $w) $peringatan[] = "[{$r['split_ratio']}] $w";
>>>>>>> 3910dc400275012fe524aad2fa49704b501341b1
                foreach ($r['models'] as $m) {
                    $aktif = ($i === $deployIdx) && ($r['deployed'] ?? false) && $m['nama_model'] === $r['best_model'];
                    $e = ModelEvaluation::create([
                        'run_id' => $runId, 'batch_perhitungan_id' => $batch->id, 'nama_model' => $m['nama_model'],
                        'rasio_split' => $r['split_ratio'], 'random_state' => $r['random_state'],
                        'jumlah_data_latih' => $r['jumlah_data_latih'], 'jumlah_data_uji' => $r['jumlah_data_uji'],
                        'accuracy' => $m['accuracy'], 'precision_macro' => $m['precision_macro'],
                        'recall_macro' => $m['recall_macro'], 'f1_macro' => $m['f1_macro'],
                        'confusion_matrix' => ['labels' => $m['labels'], 'matrix' => $m['confusion_matrix']],
                        'hyperparameters' => $m['hyperparameters'] ?? null, 'is_best' => $aktif, 'dilatih_oleh' => $user->id,
                        'salah_klasifikasi' => $m['salah_klasifikasi'] ?? [], 'pentingnya_fitur' => $m['pentingnya_fitur'] ?? null,
                        'distribusi_kelas' => $r['distribusi_kelas'] ?? null, 'id_data_uji' => $r['id_data_uji'] ?? [],
                        'stratified' => $r['stratified'] ?? true,
                    ]);
                    foreach ($m['per_class'] as $c) {
                        ModelEvaluationClass::create(['model_evaluation_id' => $e->id, 'label' => $c['label'],
                            'precision' => $c['precision'], 'recall' => $c['recall'], 'f1_score' => $c['f1_score'], 'support' => $c['support']]);
                    }
                    $evals[] = $e;
                }
            }
        });

        return ['run_id' => $runId, 'evaluations' => $evals, 'peringatan' => array_values(array_unique($peringatan))];
    }

    /** Pemenang antar split: F1 makro, lalu akurasi, seri -> Decision Tree (aturan sama dengan layanan Python). */
<<<<<<< HEAD
    private function indeksTerbaik(array $hasil): int
    {
=======
    private function indeksTerbaik(array $hasil): int {
>>>>>>> 3910dc400275012fe524aad2fa49704b501341b1
        $skor = [];
        foreach ($hasil as $i => $r) {
            $m = collect($r['models'])->firstWhere('nama_model', $r['best_model']);
            $skor[$i] = [$m['f1_macro'], $m['accuracy'], $m['nama_model'] === 'decision_tree' ? 1 : 0];
        }
        $terbaik = 0;
<<<<<<< HEAD
        foreach ($skor as $i => $s) {
            if ($s > $skor[$terbaik]) {
                $terbaik = $i;
            }
        }

=======
        foreach ($skor as $i => $s) if ($s > $skor[$terbaik]) $terbaik = $i;
>>>>>>> 3910dc400275012fe524aad2fa49704b501341b1
        return $terbaik;
    }
}
