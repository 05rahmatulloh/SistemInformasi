<?php
namespace Database\Seeders;
use App\Models\{Alternatif, Kriteria, Penilaian, User};
use Illuminate\Database\Seeder;

/** 60 pelamar dummy (seed tetap -> reproducible) untuk demo & latih model. Ganti dengan import data asli. */
class AlternatifSeeder extends Seeder {
    public function run(): void {
        mt_srand(42);
        $penilai  = User::where('role', 'penilai')->firstOrFail();
        $kriterias = Kriteria::with('skalaPenilaians')->aktif()->get();
        $prodis = ['Teknik Informatika','Sistem Informasi','Teknik Elektro','Matematika'];

        for ($i = 1; $i <= 60; $i++) {
            $a = Alternatif::updateOrCreate(
                ['nim' => sprintf('2406051%05d', $i)],
                ['nama_mahasiswa' => "Pelamar $i", 'prodi' => $prodis[$i % 4], 'semester' => mt_rand(3, 7)]
            );
            foreach ($kriterias as $k) {
                $skala = $k->skalaPenilaians[mt_rand(0, $k->skalaPenilaians->count() - 1)];
                Penilaian::updateOrCreate(
                    ['alternatif_id' => $a->id, 'kriteria_id' => $k->id],
                    ['skala_penilaian_id' => $skala->id, 'nilai_aktual' => null, 'penilai_id' => $penilai->id]
                );
            }
        }
    }
}
