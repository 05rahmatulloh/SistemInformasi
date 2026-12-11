<?php
namespace Tests\Feature;

use App\Models\{Alternatif, Kriteria, Penilaian, SkalaPenilaian, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KriteriaSkalaTest extends TestCase {
    use RefreshDatabase;

    private function admin(): User { return User::factory()->create(['role' => 'admin']); }

    private function kriteria(string $kode = 'C1'): Kriteria {
        return Kriteria::create(['kode_kriteria' => $kode, 'nama_kriteria' => "K $kode", 'jenis' => 'benefit', 'bobot' => 0.3, 'urutan' => 1]);
    }

    private function dataKriteria(array $o = []): array {
        return array_merge(['kode_kriteria' => 'C9', 'nama_kriteria' => 'Uji', 'jenis' => 'cost', 'bobot' => 0.2], $o);
    }

    public function test_hanya_admin_boleh_akses(): void {
        $this->actingAs(User::factory()->create(['role' => 'penilai']))->get('/admin/kriteria')->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'pimpinan']))->get('/admin/kriteria')->assertForbidden();
        $this->actingAs($this->admin())->get('/admin/kriteria')->assertOk();
    }

    public function test_admin_membuat_kriteria_dan_diarahkan_ke_skala(): void {
        $this->actingAs($this->admin())->post('/admin/kriteria', $this->dataKriteria())->assertRedirect();
        $this->assertDatabaseHas('kriterias', ['kode_kriteria' => 'C9', 'jenis' => 'cost']);
    }

    public function test_validasi_kode_duplikat_bobot_nol_dan_jenis(): void {
        $this->kriteria('C1');
        $a = $this->actingAs($this->admin());
        $a->post('/admin/kriteria', $this->dataKriteria(['kode_kriteria' => 'C1']))->assertSessionHasErrors('kode_kriteria');
        $a->post('/admin/kriteria', $this->dataKriteria(['bobot' => 0]))->assertSessionHasErrors('bobot');
        $a->post('/admin/kriteria', $this->dataKriteria(['jenis' => 'lain']))->assertSessionHasErrors('jenis');
    }

    public function test_update_kriteria_boleh_pakai_kode_sendiri(): void {
        $k = $this->kriteria('C1');
        $this->actingAs($this->admin())->put("/admin/kriteria/{$k->id}", $this->dataKriteria(['kode_kriteria' => 'C1', 'bobot' => 0.5]))
            ->assertRedirect('/admin/kriteria');
        $this->assertEquals(0.5, $k->fresh()->bobot);
    }

    public function test_toggle_aktif(): void {
        $k = $this->kriteria();
        $this->actingAs($this->admin())->patch("/admin/kriteria/{$k->id}/toggle");
        $this->assertFalse($k->fresh()->is_active);
    }

    public function test_skala_nilai_harus_positif_dan_unik_per_kriteria(): void {
        $k1 = $this->kriteria('C1'); $k2 = $this->kriteria('C2');
        $a = $this->actingAs($this->admin());
        $a->post("/admin/kriteria/{$k1->id}/skala", ['nilai_skala' => 0, 'deskripsi_rentang' => 'x'])->assertSessionHasErrors('nilai_skala');
        $a->post("/admin/kriteria/{$k1->id}/skala", ['nilai_skala' => 3, 'deskripsi_rentang' => 'tiga'])->assertSessionDoesntHaveErrors();
        $a->post("/admin/kriteria/{$k1->id}/skala", ['nilai_skala' => 3, 'deskripsi_rentang' => 'dup'])->assertSessionHasErrors('nilai_skala');
        // nilai sama boleh di kriteria lain
        $a->post("/admin/kriteria/{$k2->id}/skala", ['nilai_skala' => 3, 'deskripsi_rentang' => 'tiga'])->assertSessionDoesntHaveErrors();
    }

    public function test_skala_milik_kriteria_lain_ditolak(): void {
        $k1 = $this->kriteria('C1'); $k2 = $this->kriteria('C2');
        $s = $k2->skalaPenilaians()->create(['nilai_skala' => 1, 'deskripsi_rentang' => 'a']);
        $this->actingAs($this->admin())->delete("/admin/kriteria/{$k1->id}/skala/{$s->id}")->assertNotFound();
    }

    public function test_kriteria_dan_skala_yang_sudah_dipakai_tidak_bisa_dihapus(): void {
        $admin = $this->admin();
        $k = $this->kriteria();
        $s = $k->skalaPenilaians()->create(['nilai_skala' => 4, 'deskripsi_rentang' => 'empat']);
        $alt = Alternatif::create(['nim' => '1', 'nama_mahasiswa' => 'A', 'prodi' => 'TI', 'semester' => 5]);
        Penilaian::create(['alternatif_id' => $alt->id, 'kriteria_id' => $k->id, 'skala_penilaian_id' => $s->id, 'penilai_id' => $admin->id]);

        $a = $this->actingAs($admin);
        $a->delete("/admin/kriteria/{$k->id}/skala/{$s->id}")->assertSessionHasErrors('delete');
        $a->delete("/admin/kriteria/{$k->id}")->assertSessionHasErrors('delete');
        $this->assertDatabaseHas('kriterias', ['id' => $k->id]);
        $this->assertDatabaseHas('skala_penilaians', ['id' => $s->id]);
    }

    public function test_kriteria_tanpa_penilaian_bisa_dihapus_beserta_skala(): void {
        $k = $this->kriteria();
        $k->skalaPenilaians()->create(['nilai_skala' => 1, 'deskripsi_rentang' => 'satu']);
        $this->actingAs($this->admin())->delete("/admin/kriteria/{$k->id}")->assertSessionHas('success');
        $this->assertDatabaseMissing('kriterias', ['id' => $k->id]);
        $this->assertSame(0, SkalaPenilaian::count());
    }
}
