<?php

namespace Tests\Feature;

use App\Models\Alternatif;
use App\Models\BatchPerhitungan;
use App\Models\Kriteria;
use App\Models\ModelEvaluation;
use App\Models\ModelEvaluationClass;
use App\Models\Penilaian;
use App\Models\User;
use App\Services\WpService;
use Illuminate\Support\Str;

/** Pembantu pembuat data uji (2 kriteria: C1 benefit, C2 cost, masing-masing skala 1..5). */
trait BuatDataUji
{
    private function user(string $role): User
    {
        return User::factory()->create(['role' => $role]);
    }

    private function siapkanKriteria(): array
    {
        $k1 = Kriteria::create(['kode_kriteria' => 'C1', 'nama_kriteria' => 'IPK', 'jenis' => 'benefit', 'bobot' => 2, 'urutan' => 1]);
        $k2 = Kriteria::create(['kode_kriteria' => 'C2', 'nama_kriteria' => 'Penghasilan', 'jenis' => 'cost', 'bobot' => 1, 'urutan' => 2]);
        $s1 = $s2 = [];
        for ($v = 1; $v <= 5; $v++) {
            $s1[$v] = $k1->skalaPenilaians()->create(['nilai_skala' => $v, 'deskripsi_rentang' => "a$v"]);
            $s2[$v] = $k2->skalaPenilaians()->create(['nilai_skala' => $v, 'deskripsi_rentang' => "b$v"]);
        }

        return [$k1, $k2, $s1, $s2];
    }

    private function isiPelamar(User $u, array $set, int $dari, int $sampai): void
    {
        [$k1, $k2, $s1, $s2] = $set;
        for ($i = $dari; $i < $sampai; $i++) {
            $a = Alternatif::create(['nim' => sprintf('M%03d', $i), 'nama_mahasiswa' => "Pelamar $i", 'prodi' => 'TI', 'semester' => 5]);
            Penilaian::create(['alternatif_id' => $a->id, 'kriteria_id' => $k1->id, 'skala_penilaian_id' => $s1[($i % 5) + 1]->id, 'penilai_id' => $u->id]);
            Penilaian::create(['alternatif_id' => $a->id, 'kriteria_id' => $k2->id, 'skala_penilaian_id' => $s2[(intdiv($i, 5) % 5) + 1]->id, 'penilai_id' => $u->id]);
        }
    }

    private function hitungBatch(User $u, string $nama = 'Batch uji'): BatchPerhitungan
    {
        return app(WpService::class)->jalankan($u, $nama, ['mode' => 'persentil', 'persen_layak' => 30, 'persen_dipertimbangkan' => 30]);
    }

    private function buatBatch(User $u, int $n = 60): BatchPerhitungan
    {
        $this->isiPelamar($u, $this->siapkanKriteria(), 0, $n);

        return $this->hitungBatch($u);
    }

    /** Dua model (satu run) tanpa memanggil layanan Python. */
    private function buatEvaluasi(BatchPerhitungan $batch, User $u): string
    {
        $run = (string) Str::uuid();
        $labels = ['Layak', 'Dipertimbangkan', 'Tidak Layak'];
        foreach (['mlp' => 0.7, 'decision_tree' => 0.8] as $nama => $acc) {
            $e = ModelEvaluation::create([
                'run_id' => $run, 'batch_perhitungan_id' => $batch->id, 'nama_model' => $nama, 'rasio_split' => '80:20', 'random_state' => 123,
                'jumlah_data_latih' => 48, 'jumlah_data_uji' => 12, 'accuracy' => $acc, 'precision_macro' => $acc, 'recall_macro' => $acc, 'f1_macro' => $acc,
                'confusion_matrix' => ['labels' => $labels, 'matrix' => [[3, 0, 0], [0, 3, 0], [0, 0, 6]]], 'hyperparameters' => ['random_state' => 123],
                'is_best' => $nama === 'decision_tree', 'dilatih_oleh' => $u->id,
                'salah_klasifikasi' => [['id' => 1, 'aktual' => 'Layak', 'prediksi' => 'Tidak Layak', 'keyakinan' => 0.9]],
                'distribusi_kelas' => null, 'id_data_uji' => [1, 2], 'stratified' => true,
            ]);
            foreach ($labels as $l) {
                ModelEvaluationClass::create(['model_evaluation_id' => $e->id, 'label' => $l, 'precision' => $acc, 'recall' => $acc, 'f1_score' => $acc, 'support' => 4]);
            }
        }

        return $run;
    }
}
