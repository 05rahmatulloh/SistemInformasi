<?php
namespace Database\Seeders;
use App\Models\Kriteria;
use Illuminate\Database\Seeder;

/** Kriteria awal = contoh. Ubah lewat CRUD web setelah wawancara narasumber. */
class KriteriaSeeder extends Seeder {
    public function run(): void {
        $data = [
            ['C1','IPK','benefit',0.30,[[1,'< 2.75'],[2,'2.75 - 3.00'],[3,'3.01 - 3.25'],[4,'3.26 - 3.50'],[5,'> 3.50']]],
            ['C2','Penghasilan Orang Tua','cost',0.25,[[1,'< Rp 1 jt'],[2,'Rp 1 - 2 jt'],[3,'Rp 2 - 4 jt'],[4,'Rp 4 - 6 jt'],[5,'> Rp 6 jt']]],
            ['C3','Jumlah Tanggungan Orang Tua','benefit',0.15,[[1,'1 orang'],[2,'2 orang'],[3,'3 orang'],[4,'4 orang'],[5,'>= 5 orang']]],
            ['C4','Prestasi Akademik/Non-Akademik','benefit',0.15,[[1,'Tidak ada'],[2,'Tingkat kampus'],[3,'Tingkat kota/kab'],[4,'Tingkat provinsi'],[5,'Nasional/Internasional']]],
            ['C5','Keaktifan Organisasi','benefit',0.10,[[1,'Tidak aktif'],[2,'Anggota'],[3,'Pengurus'],[4,'Koordinator/Kabid'],[5,'Ketua']]],
            ['C6','UKT','cost',0.05,[[1,'UKT Gol. 1-2'],[2,'UKT Gol. 3'],[3,'UKT Gol. 4'],[4,'UKT Gol. 5'],[5,'UKT Gol. 6+']]],
        ];
        foreach ($data as $i => [$kode, $nama, $jenis, $bobot, $skala]) {
            $k = Kriteria::updateOrCreate(['kode_kriteria' => $kode],
                ['nama_kriteria' => $nama, 'jenis' => $jenis, 'bobot' => $bobot, 'urutan' => $i + 1]);
            foreach ($skala as [$nilai, $desk]) {
                $k->skalaPenilaians()->updateOrCreate(['nilai_skala' => $nilai], ['deskripsi_rentang' => $desk]);
            }
        }
    }
}
