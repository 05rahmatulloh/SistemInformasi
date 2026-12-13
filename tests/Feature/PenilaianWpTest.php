<?php
namespace Tests\Feature;

use App\Models\{Alternatif, BatchPerhitungan, Kriteria, Penilaian, User};
use App\Services\WpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PenilaianWpTest extends TestCase {
    use RefreshDatabase;

    private function user(string $role): User { return User::factory()->create(['role' => $role]); }

    /** 1 kriteria benefit dengan skala 1..10 dan 10 pelamar bernilai 1..10 (V semuanya berbeda). */
    private function sepuluhPelamar(User $penilai): Kriteria {
        $k = Kriteria::create(['kode_kriteria' => 'C1', 'nama_kriteria' => 'IPK', 'jenis' => 'benefit', 'bobot' => 1, 'urutan' => 1]);
        for ($i = 1; $i <= 10; $i++) {
            $s = $k->skalaPenilaians()->create(['nilai_skala' => $i, 'deskripsi_rentang' => "n$i"]);
            $a = Alternatif::create(['nim' => sprintf('N%02d', $i), 'nama_mahasiswa' => "P$i", 'prodi' => 'TI', 'semester' => 5]);
            Penilaian::create(['alternatif_id' => $a->id, 'kriteria_id' => $k->id, 'skala_penilaian_id' => $s->id, 'penilai_id' => $penilai->id]);
        }
        return $k;
    }

    public function test_hak_akses_per_role(): void {
        $this->actingAs($this->user('pimpinan'))->get('/penilai/wp')->assertForbidden();
        $this->actingAs($this->user('pimpinan'))->get('/penilai/alternatif')->assertForbidden();
        $this->actingAs($this->user('penilai'))->get('/penilai/wp')->assertOk();
        $this->actingAs($this->user('penilai'))->get('/penilai/alternatif')->assertOk();
    }

    public function test_penilai_menyimpan_nilai_dengan_skala_yang_benar(): void {
        $penilai = $this->user('penilai');
        $k = Kriteria::create(['kode_kriteria' => 'C1', 'nama_kriteria' => 'IPK', 'jenis' => 'benefit', 'bobot' => 1, 'urutan' => 1]);
        $s = $k->skalaPenilaians()->create(['nilai_skala' => 4, 'deskripsi_rentang' => 'empat']);
        $a = Alternatif::create(['nim' => '1', 'nama_mahasiswa' => 'A', 'prodi' => 'TI', 'semester' => 5]);

        $this->actingAs($penilai)->put("/penilai/alternatif/{$a->id}/nilai", ['skala' => [$k->id => $s->id], 'nilai_aktual' => [$k->id => '3.62']])
            ->assertRedirect('/penilai/alternatif');
        $this->assertDatabaseHas('penilaians', ['alternatif_id' => $a->id, 'kriteria_id' => $k->id, 'skala_penilaian_id' => $s->id, 'penilai_id' => $penilai->id]);

        // simpan ulang = memperbarui, bukan menggandakan
        $this->actingAs($penilai)->put("/penilai/alternatif/{$a->id}/nilai", ['skala' => [$k->id => $s->id]]);
        $this->assertSame(1, Penilaian::count());
    }

    public function test_skala_milik_kriteria_lain_ditolak(): void {
        $k1 = Kriteria::create(['kode_kriteria' => 'C1', 'nama_kriteria' => 'A', 'jenis' => 'benefit', 'bobot' => 1, 'urutan' => 1]);
        $k2 = Kriteria::create(['kode_kriteria' => 'C2', 'nama_kriteria' => 'B', 'jenis' => 'cost', 'bobot' => 1, 'urutan' => 2]);
        $s1 = $k1->skalaPenilaians()->create(['nilai_skala' => 1, 'deskripsi_rentang' => 'x']);
        $s2 = $k2->skalaPenilaians()->create(['nilai_skala' => 1, 'deskripsi_rentang' => 'y']);
        $a = Alternatif::create(['nim' => '1', 'nama_mahasiswa' => 'A', 'prodi' => 'TI', 'semester' => 5]);

        $this->actingAs($this->user('penilai'))->put("/penilai/alternatif/{$a->id}/nilai", ['skala' => [$k1->id => $s2->id, $k2->id => $s2->id]])
            ->assertSessionHasErrors("skala.{$k1->id}");
        $this->assertSame(0, Penilaian::count());
    }

    public function test_batch_wp_tersimpan_dengan_label_persentil(): void {
        $penilai = $this->user('penilai');
        $this->sepuluhPelamar($penilai);

        $this->actingAs($penilai)->post('/penilai/wp/hitung', [
            'nama_batch' => 'Uji', 'mode' => 'persentil', 'persen_layak' => 30, 'persen_dipertimbangkan' => 30,
        ])->assertRedirect();

        $batch = BatchPerhitungan::firstOrFail();
        $label = $batch->hasil()->get()->countBy('label_kelayakan');
        $this->assertSame(3, $label['Layak']);
        $this->assertSame(3, $label['Dipertimbangkan']);
        $this->assertSame(4, $label['Tidak Layak']);
        $this->assertEqualsWithDelta(1.0, (float) $batch->hasil()->sum('vektor_v'), 1e-9);
        $this->assertSame(10, $batch->nilaiSnapshots()->count());
        $this->assertSame(1, $batch->snapshots()->count());
        $this->assertSame('N10', $batch->hasil()->first()->alternatif->nim); // peringkat 1 = nilai tertinggi

        $this->actingAs($penilai)->get("/penilai/wp/{$batch->id}")->assertOk()->assertSee('Langkah 4');
    }

    public function test_mode_dua_kelas(): void {
        $penilai = $this->user('penilai');
        $this->sepuluhPelamar($penilai);
        $this->actingAs($penilai)->post('/penilai/wp/hitung', [
            'nama_batch' => 'Dua', 'mode' => 'persentil', 'persen_layak' => 40, 'persen_dipertimbangkan' => 0,
        ]);
        $label = BatchPerhitungan::firstOrFail()->hasil()->get()->countBy('label_kelayakan');
        $this->assertSame(4, $label['Layak']);
        $this->assertSame(6, $label['Tidak Layak']);
        $this->assertArrayNotHasKey('Dipertimbangkan', $label->all());
    }

    public function test_pelamar_dengan_nilai_tidak_lengkap_dilewati(): void {
        $penilai = $this->user('penilai');
        $this->sepuluhPelamar($penilai);
        Alternatif::create(['nim' => 'KOSONG', 'nama_mahasiswa' => 'Tanpa nilai', 'prodi' => 'TI', 'semester' => 3]);

        $this->actingAs($penilai)->post('/penilai/wp/hitung', ['nama_batch' => 'X', 'mode' => 'persentil', 'persen_layak' => 30, 'persen_dipertimbangkan' => 30])
            ->assertSessionHas('warning');
        $this->assertSame(10, BatchPerhitungan::firstOrFail()->hasil()->count());
    }

    public function test_batch_lama_tidak_berubah_saat_bobot_dan_nilai_diubah(): void {
        $penilai = $this->user('penilai');
        $k = $this->sepuluhPelamar($penilai);
        $svc = app(WpService::class);
        $batch = $svc->jalankan($penilai, 'Awal', ['mode' => 'persentil', 'persen_layak' => 30, 'persen_dipertimbangkan' => 30]);
        $sebelum = $svc->detail($batch);

        $k->update(['bobot' => 99, 'jenis' => 'cost']);
        Penilaian::query()->update(['skala_penilaian_id' => $k->skalaPenilaians()->first()->id]);

        $sesudah = $svc->detail($batch->fresh());
        $this->assertEqualsWithDelta($sebelum['alternatifs'][0]['V'], $sesudah['alternatifs'][0]['V'], 1e-12);
        $this->assertSame($sebelum['kriterias'][0]['bobot'], $sesudah['kriterias'][0]['bobot']);
        $this->assertSame('benefit', $sesudah['kriterias'][0]['jenis']);
    }

    public function test_persentase_tidak_valid_ditolak(): void {
        $penilai = $this->user('penilai');
        $this->sepuluhPelamar($penilai);
        $this->actingAs($penilai)->post('/penilai/wp/hitung', ['nama_batch' => 'X', 'mode' => 'persentil', 'persen_layak' => 60, 'persen_dipertimbangkan' => 50])
            ->assertSessionHasErrors('hitung');
        $this->assertSame(0, BatchPerhitungan::count());
    }

    public function test_simulasi_tidak_menyimpan_apa_pun(): void {
        $penilai = $this->user('penilai');
        $k = $this->sepuluhPelamar($penilai);
        $ids = Alternatif::orderBy('nim')->limit(3)->pluck('id')->all();
        $this->actingAs($penilai)->post('/penilai/wp-simulasi', ['alternatif_id' => $ids, 'bobot' => [$k->id => 5]])
            ->assertOk()->assertSee('Langkah 1');
        $this->assertSame(0, BatchPerhitungan::count());
        $this->assertEquals(1, $k->fresh()->bobot);
    }

    public function test_hanya_admin_boleh_hapus_batch(): void {
        $penilai = $this->user('penilai');
        $this->sepuluhPelamar($penilai);
        $batch = app(WpService::class)->jalankan($penilai, 'Hapus', ['mode' => 'persentil', 'persen_layak' => 30, 'persen_dipertimbangkan' => 30]);
        $this->actingAs($penilai)->delete("/admin/wp/{$batch->id}")->assertForbidden();
        $this->actingAs($this->user('admin'))->delete("/admin/wp/{$batch->id}")->assertRedirect('/penilai/wp');
        $this->assertSame(0, BatchPerhitungan::count());
    }

    public function test_kriteria_pada_batch_tidak_bisa_dihapus(): void {
        $penilai = $this->user('penilai');
        $k = $this->sepuluhPelamar($penilai);
        app(WpService::class)->jalankan($penilai, 'B', ['mode' => 'persentil', 'persen_layak' => 30, 'persen_dipertimbangkan' => 30]);
        Penilaian::query()->delete(); // lolos pemeriksaan "dipakai penilaian", tetapi masih ada di snapshot batch
        $this->actingAs($this->user('admin'))->delete("/admin/kriteria/{$k->id}")->assertSessionHasErrors('delete');
        $this->assertDatabaseHas('kriterias', ['id' => $k->id]);
    }
}
