<?php
namespace Tests\Feature;

use App\Models\{Alternatif, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class AlternatifTest extends TestCase {
    use RefreshDatabase;

    private function admin(): User { return User::factory()->create(['role' => 'admin']); }
    private function csv(string $isi): UploadedFile { return UploadedFile::fake()->createWithContent('pelamar.csv', $isi); }
    private const HEADER = "nim,nama_mahasiswa,prodi,semester,status_manual_narasumber\n";

    public function test_hanya_admin_boleh_akses(): void {
        $this->actingAs(User::factory()->create(['role' => 'penilai']))->get('/admin/alternatif')->assertForbidden();
        $this->actingAs($this->admin())->get('/admin/alternatif')->assertOk();
    }

    public function test_crud_dasar_dan_validasi(): void {
        $a = $this->actingAs($this->admin());
        $data = ['nim' => '111', 'nama_mahasiswa' => 'Ani', 'prodi' => 'TI', 'semester' => 5];
        $a->post('/admin/alternatif', $data)->assertRedirect('/admin/alternatif');
        $this->assertDatabaseHas('alternatifs', ['nim' => '111']);

        $a->post('/admin/alternatif', $data)->assertSessionHasErrors('nim');                     // duplikat
        $a->post('/admin/alternatif', array_merge($data, ['nim' => '222', 'semester' => 20]))->assertSessionHasErrors('semester');
        $a->post('/admin/alternatif', array_merge($data, ['nim' => '333', 'status_manual_narasumber' => 'x']))->assertSessionHasErrors('status_manual_narasumber');

        $id = Alternatif::where('nim', '111')->value('id');
        $a->put("/admin/alternatif/$id", array_merge($data, ['nama_mahasiswa' => 'Ani B']))->assertRedirect('/admin/alternatif');
        $this->assertSame('Ani B', Alternatif::find($id)->nama_mahasiswa);
        $a->delete("/admin/alternatif/$id");
        $this->assertDatabaseMissing('alternatifs', ['id' => $id]);
    }

    public function test_import_csv_membuat_dan_memperbarui(): void {
        Alternatif::create(['nim' => '111', 'nama_mahasiswa' => 'Lama', 'prodi' => 'TI', 'semester' => 3]);
        $isi = self::HEADER."111,Baru,SI,5,layak\n222,Budi,TI,7,\n";
        $this->actingAs($this->admin())->post('/admin/alternatif/import', ['file' => $this->csv($isi)])
            ->assertRedirect('/admin/alternatif')->assertSessionHas('success');

        $this->assertSame(2, Alternatif::count());
        $lama = Alternatif::where('nim', '111')->first();
        $this->assertSame('Baru', $lama->nama_mahasiswa);
        $this->assertSame('Layak', $lama->status_manual_narasumber);   // dinormalisasi
    }

    public function test_import_dengan_satu_baris_salah_membatalkan_semua(): void {
        $isi = self::HEADER."111,Ani,TI,5,\n222,Budi,TI,99,\n333,,TI,4,\n111,Dobel,TI,5,\n";
        $this->actingAs($this->admin())->post('/admin/alternatif/import', ['file' => $this->csv($isi)])
            ->assertSessionHas('import_errors')->assertSessionHasErrors('file');
        $this->assertSame(0, Alternatif::count());
    }

    public function test_import_file_kosong_ditolak(): void {
        $this->actingAs($this->admin())->post('/admin/alternatif/import', ['file' => $this->csv(self::HEADER)])
            ->assertSessionHas('import_errors');
    }

    public function test_hapus_semua_butuh_konfirmasi(): void {
        Alternatif::create(['nim' => '1', 'nama_mahasiswa' => 'A', 'prodi' => 'TI', 'semester' => 1]);
        $a = $this->actingAs($this->admin());
        $a->delete('/admin/alternatif-semua', ['konfirmasi' => 'salah'])->assertSessionHasErrors('konfirmasi');
        $this->assertSame(1, Alternatif::count());
        $a->delete('/admin/alternatif-semua', ['konfirmasi' => 'HAPUS SEMUA']);
        $this->assertSame(0, Alternatif::count());
    }

    public function test_template_bisa_diunduh(): void {
        $this->actingAs($this->admin())->get('/admin/alternatif/template')->assertOk();
    }
}
