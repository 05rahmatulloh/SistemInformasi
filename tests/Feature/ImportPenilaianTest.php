<?php

namespace Tests\Feature;

use App\Models\Alternatif;
use App\Models\Penilaian;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

class ImportPenilaianTest extends TestCase
{
    use BuatDataUji, RefreshDatabase;

    private function siap(): array
    {
        $set = $this->siapkanKriteria();
        foreach (['A1' => 'Ani', 'A2' => 'Budi', 'A3' => 'Cici'] as $nim => $nama) {
            Alternatif::create(['nim' => $nim, 'nama_mahasiswa' => $nama, 'prodi' => 'TI', 'semester' => 5]);
        }

        return $set;
    }

    private function csv(string $isi): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('nilai.csv', $isi);
    }

    public function test_hanya_penilai_dan_admin(): void
    {
        $this->actingAs($this->user('pimpinan'))->get('/penilai/import')->assertForbidden();
        $this->actingAs($this->user('penilai'))->get('/penilai/import')->assertOk();
    }

    public function test_import_membuat_lalu_memperbarui(): void
    {
        [$k1, $k2, $s1, $s2] = $this->siap();
        $u = $this->user('penilai');
        $isi = "nim,nama_mahasiswa,C1,C2\nA1,Ani,4,2\nA2,Budi,5,1\nA3,Cici,3,3\n";
        $this->actingAs($u)->post('/penilai/import', ['file' => $this->csv($isi)])->assertRedirect('/penilai/import')->assertSessionHas('success');
        $this->assertSame(6, Penilaian::count());
        $a1 = Alternatif::where('nim', 'A1')->first();
        $this->assertSame($s1[4]->id, Penilaian::where(['alternatif_id' => $a1->id, 'kriteria_id' => $k1->id])->value('skala_penilaian_id'));
        $this->assertSame($u->id, Penilaian::first()->penilai_id);

        $this->actingAs($u)->post('/penilai/import', ['file' => $this->csv("nim,C1,C2\nA1,1,1\n")])->assertSessionHas('success');
        $this->assertSame(6, Penilaian::count());
        $this->assertSame($s1[1]->id, Penilaian::where(['alternatif_id' => $a1->id, 'kriteria_id' => $k1->id])->value('skala_penilaian_id'));
    }

    public function test_satu_baris_salah_membatalkan_semua(): void
    {
        $this->siap();
        $isi = "nim,C1,C2\nA1,4,2\nA2,9,1\nZZZ,3,3\nA3,3,\nA1,2,2\n";
        $this->actingAs($this->user('penilai'))->post('/penilai/import', ['file' => $this->csv($isi)])
            ->assertSessionHas('import_errors')->assertSessionHasErrors('file');
        $this->assertSame(0, Penilaian::count());
        $galat = implode(' | ', session('import_errors'));
        $this->assertStringContainsString('nilai 9 tidak ada pada skala C1', $galat);
        $this->assertStringContainsString('NIM ZZZ tidak ditemukan', $galat);
        $this->assertStringContainsString('nilai C2 kosong', $galat);
        $this->assertStringContainsString('duplikat', $galat);
    }

    public function test_kolom_kriteria_hilang_ditolak(): void
    {
        $this->siap();
        $this->actingAs($this->user('penilai'))->post('/penilai/import', ['file' => $this->csv("nim,C1\nA1,4\n")])->assertSessionHas('import_errors');
        $this->assertStringContainsString('C2', session('import_errors')[0]);
        $this->assertSame(0, Penilaian::count());
    }

    public function test_template_berisi_kolom_kriteria_dan_nim(): void
    {
        $this->siap();
        Excel::fake();
        $this->actingAs($this->user('penilai'))->get('/penilai/import/template')->assertOk();
        Excel::assertDownloaded('template-penilaian.xlsx', fn ($e) => $e->headings() === ['nim', 'nama_mahasiswa', 'C1', 'C2'] && count($e->array()) === 3);
    }

    public function test_isi_massal_hanya_untuk_yang_belum_bernilai(): void
    {
        [$k1, $k2, $s1] = $this->siap();
        $u = $this->user('penilai');
        $a1 = Alternatif::where('nim', 'A1')->first();
        Penilaian::create(['alternatif_id' => $a1->id, 'kriteria_id' => $k1->id, 'skala_penilaian_id' => $s1[5]->id, 'penilai_id' => $u->id]);

        $this->actingAs($u)->post("/penilai/import/massal/{$k1->id}", ['skala_id' => $s1[2]->id])->assertSessionHas('success');
        $this->assertSame(3, Penilaian::where('kriteria_id', $k1->id)->count());
        $this->assertSame($s1[5]->id, Penilaian::where(['alternatif_id' => $a1->id, 'kriteria_id' => $k1->id])->value('skala_penilaian_id'));   // tidak ditimpa
        $this->assertSame(2, Penilaian::where(['kriteria_id' => $k1->id, 'skala_penilaian_id' => $s1[2]->id])->count());
    }

    public function test_isi_massal_menolak_skala_kriteria_lain_dan_kriteria_nonaktif(): void
    {
        [$k1, $k2, $s1, $s2] = $this->siap();
        $u = $this->user('penilai');
        $this->actingAs($u)->post("/penilai/import/massal/{$k1->id}", ['skala_id' => $s2[1]->id])->assertSessionHasErrors('skala_id');
        $k2->update(['is_active' => false]);
        $this->actingAs($u)->post("/penilai/import/massal/{$k2->id}", ['skala_id' => $s2[1]->id])->assertNotFound();
        $this->assertSame(0, Penilaian::count());
    }
}
