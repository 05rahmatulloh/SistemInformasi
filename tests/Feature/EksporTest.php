<?php

namespace Tests\Feature;

use App\Models\Alternatif;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

class EksporTest extends TestCase
{
    use BuatDataUji, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['ml.base_url' => 'http://ml.test', 'ml.api_key' => 'k']);
    }

    public function test_akses_dibatasi(): void
    {
        $this->get('/pimpinan/ekspor/seleksi/pdf')->assertRedirect('/login');
        $this->actingAs($this->user('penilai'))->get('/pimpinan/ekspor/seleksi/pdf')->assertForbidden();
        $this->actingAs($this->user('pimpinan'))->get('/pimpinan/ekspor/lain/pdf')->assertNotFound();
        $this->actingAs($this->user('pimpinan'))->get('/pimpinan/ekspor/seleksi/doc')->assertNotFound();
    }

    public function test_tanpa_data_404(): void
    {
        $this->actingAs($this->user('pimpinan'))->get('/pimpinan/ekspor/seleksi/csv')->assertNotFound();
        $this->actingAs($this->user('pimpinan'))->get('/pimpinan/ekspor/evaluasi/csv')->assertNotFound();
    }

    public function test_seleksi_csv_dan_excel(): void
    {
        $admin = $this->user('admin');
        $batch = $this->buatBatch($admin);
        Excel::fake();

        $pimpinan = $this->user('pimpinan');
        $this->actingAs($pimpinan)->get("/pimpinan/ekspor/seleksi/csv?batch={$batch->id}")->assertOk();
        Excel::assertDownloaded("seleksi-batch-{$batch->id}.csv", fn ($e) => count($e->array()) === 60 && $e->headings()[0] === 'Peringkat');

        $this->actingAs($pimpinan)->get("/pimpinan/ekspor/seleksi/excel?batch={$batch->id}")->assertOk();
        Excel::assertDownloaded("seleksi-batch-{$batch->id}.xlsx", fn ($e) => count($e->sheets()) === 3);
    }

    public function test_seleksi_pdf_asli(): void
    {
        $this->buatBatch($this->user('admin'));
        $r = $this->actingAs($this->user('pimpinan'))->get('/pimpinan/ekspor/seleksi/pdf')->assertOk();
        $this->assertStringStartsWith('%PDF', $r->getContent());
    }

    public function test_evaluasi_semua_format(): void
    {
        $admin = $this->user('admin');
        $run = $this->buatEvaluasi($this->buatBatch($admin), $admin);
        $pimpinan = $this->user('pimpinan');

        $pdf = $this->actingAs($pimpinan)->get("/pimpinan/ekspor/evaluasi/pdf?run=$run")->assertOk();
        $this->assertStringStartsWith('%PDF', $pdf->getContent());

        Excel::fake();
        $nama = 'evaluasi-'.substr($run, 0, 8);
        $this->actingAs($pimpinan)->get("/pimpinan/ekspor/evaluasi/excel?run=$run")->assertOk();
        Excel::assertDownloaded("$nama.xlsx", fn ($e) => count($e->sheets()) === 4);
        $this->actingAs($pimpinan)->get("/pimpinan/ekspor/evaluasi/csv?run=$run")->assertOk();
        Excel::assertDownloaded("$nama.csv", fn ($e) => count($e->array()) === 2 && $e->headings()[0] === 'Model');
    }

    public function test_perbandingan_dengan_ml_hidup_dan_mati(): void
    {
        $admin = $this->user('admin');
        $this->buatEvaluasi($this->buatBatch($admin), $admin);
        Alternatif::orderBy('id')->limit(10)->update(['status_manual_narasumber' => 'Layak']);
        $pimpinan = $this->user('pimpinan');

        Http::fake(['ml.test/predict/batch' => fn ($req) => Http::response(['model' => 'x', 'trained_at' => 'x', 'results' => array_map(
            fn ($i) => ['id' => $i['id'], 'label' => 'Layak', 'probability' => 0.9, 'probabilities' => []], $req['items'])])]);
        Excel::fake();
        $this->actingAs($pimpinan)->get('/pimpinan/ekspor/perbandingan/excel')->assertOk();
        Excel::assertDownloaded('uji-banding-narasumber.xlsx', fn ($e) => count($e->sheets()[0]->array()) === 10 && $e->sheets()[0]->array()[0][4] === 'Layak');

        // layanan ML mati: ekspor tetap jalan, kolom prediksi kosong
        Http::swap(new Factory);
        Http::fake(function () {
            throw new ConnectionException('refused');
        });
        Excel::fake();
        $this->actingAs($pimpinan)->get('/pimpinan/ekspor/perbandingan/csv')->assertOk();
        Excel::assertDownloaded('uji-banding-narasumber.csv', fn ($e) => $e->array()[0][4] === null);

        $pdf = $this->actingAs($pimpinan)->get('/pimpinan/ekspor/perbandingan/pdf')->assertOk();
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
    }

    public function test_nama_berawalan_rumus_di_ekspor_dinetralkan(): void
    {
        $admin = $this->user('admin');
        $batch = $this->buatBatch($admin, 10);
        Alternatif::orderBy('id')->first()->update(['nama_mahasiswa' => '=HYPERLINK("http://x")']);
        Excel::fake();
        $this->actingAs($this->user('pimpinan'))->get("/pimpinan/ekspor/seleksi/csv?batch={$batch->id}")->assertOk();
        Excel::assertDownloaded("seleksi-batch-{$batch->id}.csv", function ($e) {
            foreach ($e->array() as $baris) {
                if (str_starts_with((string) $baris[2], '=')) {
                    return false;
                }
            }

            return collect($e->array())->contains(fn ($b) => $b[2] === "'=HYPERLINK(\"http://x\")");
        });
    }
}
