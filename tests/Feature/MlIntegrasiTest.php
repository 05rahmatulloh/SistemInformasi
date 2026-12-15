<?php
<<<<<<< HEAD

namespace Tests\Feature;

use App\Models\Alternatif;
use App\Models\BatchPerhitungan;
use App\Models\Kriteria;
use App\Models\ModelEvaluation;
use App\Models\ModelEvaluationClass;
use App\Models\Penilaian;
use App\Models\PredictionLog;
use App\Models\User;
use App\Services\MlClient;
use App\Services\WpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MlIntegrasiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
=======
namespace Tests\Feature;

use App\Models\{Alternatif, BatchPerhitungan, Kriteria, ModelEvaluation, ModelEvaluationClass, Penilaian, PredictionLog, User};
use App\Services\{MlClient, WpService};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\{Cache, Http};
use Tests\TestCase;

class MlIntegrasiTest extends TestCase {
    use RefreshDatabase;

    protected function setUp(): void {
>>>>>>> 3910dc400275012fe524aad2fa49704b501341b1
        parent::setUp();
        config(['ml.base_url' => 'http://ml.test', 'ml.api_key' => 'kunci', 'ml.min_records' => 60]);
        Cache::flush();
    }

<<<<<<< HEAD
    private function user(string $role): User
    {
        return User::factory()->create(['role' => $role]);
    }

    /** 60 pelamar, 2 kriteria (C1 benefit, C2 cost), sudah dihitung WP. */
    private function batch60(User $u, string $kode1 = 'C1'): BatchPerhitungan
    {
=======
    private function user(string $role): User { return User::factory()->create(['role' => $role]); }

    /** 60 pelamar, 2 kriteria (C1 benefit, C2 cost), sudah dihitung WP. */
    private function batch60(User $u, string $kode1 = 'C1'): BatchPerhitungan {
>>>>>>> 3910dc400275012fe524aad2fa49704b501341b1
        $k1 = Kriteria::create(['kode_kriteria' => $kode1, 'nama_kriteria' => 'IPK', 'jenis' => 'benefit', 'bobot' => 2, 'urutan' => 1]);
        $k2 = Kriteria::create(['kode_kriteria' => 'C2', 'nama_kriteria' => 'Penghasilan', 'jenis' => 'cost', 'bobot' => 1, 'urutan' => 2]);
        $s1 = $s2 = [];
        for ($v = 1; $v <= 5; $v++) {
            $s1[$v] = $k1->skalaPenilaians()->create(['nilai_skala' => $v, 'deskripsi_rentang' => "a$v"]);
            $s2[$v] = $k2->skalaPenilaians()->create(['nilai_skala' => $v, 'deskripsi_rentang' => "b$v"]);
        }
        for ($i = 0; $i < 60; $i++) {
            $a = Alternatif::create(['nim' => sprintf('M%03d', $i), 'nama_mahasiswa' => "Pelamar $i", 'prodi' => 'TI', 'semester' => 5]);
            Penilaian::create(['alternatif_id' => $a->id, 'kriteria_id' => $k1->id, 'skala_penilaian_id' => $s1[($i % 5) + 1]->id, 'penilai_id' => $u->id]);
            Penilaian::create(['alternatif_id' => $a->id, 'kriteria_id' => $k2->id, 'skala_penilaian_id' => $s2[(intdiv($i, 5) % 5) + 1]->id, 'penilai_id' => $u->id]);
        }
<<<<<<< HEAD

=======
>>>>>>> 3910dc400275012fe524aad2fa49704b501341b1
        return app(WpService::class)->jalankan($u, 'Batch uji', ['mode' => 'persentil', 'persen_layak' => 30, 'persen_dipertimbangkan' => 30]);
    }

    /** Respons /train palsu dengan bentuk yang sama seperti layanan Python. */
<<<<<<< HEAD
    private function respons(string $split = '80:20', string $best = 'decision_tree', float $accTree = 0.8, float $accMlp = 0.7, bool $deployed = true): array
    {
=======
    private function respons(string $split = '80:20', string $best = 'decision_tree', float $accTree = 0.8, float $accMlp = 0.7, bool $deployed = true): array {
>>>>>>> 3910dc400275012fe524aad2fa49704b501341b1
        $labels = ['Layak', 'Dipertimbangkan', 'Tidak Layak'];
        $model = fn (string $nama, float $acc) => [
            'nama_model' => $nama, 'accuracy' => $acc, 'precision_macro' => $acc, 'recall_macro' => $acc, 'f1_macro' => $acc,
            'labels' => $labels, 'confusion_matrix' => [[3, 0, 0], [0, 3, 0], [0, 0, 6]],
            'per_class' => array_map(fn ($l) => ['label' => $l, 'precision' => $acc, 'recall' => $acc, 'f1_score' => $acc, 'support' => 4], $labels),
            'hyperparameters' => ['random_state' => 123],
            'salah_klasifikasi' => [['id' => 1, 'aktual' => 'Layak', 'prediksi' => 'Tidak Layak', 'keyakinan' => 0.9]],
        ];
<<<<<<< HEAD

=======
>>>>>>> 3910dc400275012fe524aad2fa49704b501341b1
        return [
            'split_ratio' => $split, 'random_state' => 123, 'stratified' => true, 'jumlah_data' => 60,
            'jumlah_data_latih' => $split === '80:20' ? 48 : 42, 'jumlah_data_uji' => $split === '80:20' ? 12 : 18,
            'distribusi_kelas' => ['latih' => ['Layak' => 14], 'uji' => ['Layak' => 4]], 'id_data_uji' => [1, 2, 3],
            'labels' => $labels,
            'models' => [$model('mlp', $accMlp), $model('decision_tree', $accTree) + ['pentingnya_fitur' => ['C1' => 0.6, 'C2' => 0.4]]],
            'best_model' => $best, 'warnings' => [], 'deployed' => $deployed,
        ];
    }

<<<<<<< HEAD
    private function stubs(array $override = []): array
    {
        return $override + [
            'ml.test/health' => Http::response(['status' => 'ok', 'model_loaded' => true]),
            'ml.test/train' => Http::response($this->respons()),
=======
    private function stubs(array $override = []): array {
        return $override + [
            'ml.test/health'  => Http::response(['status' => 'ok', 'model_loaded' => true]),
            'ml.test/train'   => Http::response($this->respons()),
>>>>>>> 3910dc400275012fe524aad2fa49704b501341b1
            'ml.test/predict' => Http::response(['label' => 'Layak', 'probability' => 0.87,
                'probabilities' => ['Layak' => 0.87, 'Dipertimbangkan' => 0.10, 'Tidak Layak' => 0.03], 'model' => 'decision_tree', 'trained_at' => 'x']),
            'ml.test/predict/batch' => function ($request) {
                return Http::response(['model' => 'decision_tree', 'trained_at' => 'x', 'results' => array_map(
                    fn ($it) => ['id' => $it['id'], 'label' => 'Layak', 'probability' => 0.9, 'probabilities' => ['Layak' => 0.9]], $request['items'])]);
            },
        ];
    }

<<<<<<< HEAD
    private function latih(User $admin, string $split = '80:20', array $extra = [])
    {
=======
    private function latih(User $admin, string $split = '80:20', array $extra = []) {
>>>>>>> 3910dc400275012fe524aad2fa49704b501341b1
        return $this->actingAs($admin)->post('/admin/model/train', $extra + ['batch_id' => BatchPerhitungan::firstOrFail()->id, 'split' => $split, 'random_state' => 123]);
    }

    // ------------------------------------------------------------------ akses & fallback
<<<<<<< HEAD
    public function test_hak_akses_per_role(): void
    {
=======
    public function test_hak_akses_per_role(): void {
>>>>>>> 3910dc400275012fe524aad2fa49704b501341b1
        Http::fake($this->stubs());
        $this->actingAs($this->user('pimpinan'))->get('/admin/model')->assertForbidden();
        $this->actingAs($this->user('penilai'))->get('/pimpinan/ringkasan')->assertForbidden();
        $this->actingAs($this->user('penilai'))->get('/pimpinan/evaluasi')->assertForbidden();
        foreach (['/pimpinan/ringkasan', '/pimpinan/evaluasi', '/pimpinan/perbandingan'] as $url) {
            $this->actingAs($this->user('pimpinan'))->get($url)->assertOk();
        }
        $this->actingAs($this->user('admin'))->get('/admin/model')->assertOk();
    }

<<<<<<< HEAD
    public function test_status_ml_graceful_saat_layanan_mati(): void
    {
        Http::fake(function () {
            throw new ConnectionException('refused');
        });
=======
    public function test_status_ml_graceful_saat_layanan_mati(): void {
        Http::fake(function () { throw new ConnectionException('refused'); });
>>>>>>> 3910dc400275012fe524aad2fa49704b501341b1
        $this->assertFalse(app(MlClient::class)->status()['ok']);
        $admin = $this->user('admin');
        $this->actingAs($admin)->get('/admin/model')->assertOk()->assertSee('Tidak terhubung');
        $this->actingAs($admin)->get('/dashboard')->assertOk()->assertSee('Tidak terhubung');
    }

    // ------------------------------------------------------------------ pelatihan
<<<<<<< HEAD
    public function test_latih_satu_split_menyimpan_evaluasi_dan_menandai_model_aktif(): void
    {
=======
    public function test_latih_satu_split_menyimpan_evaluasi_dan_menandai_model_aktif(): void {
>>>>>>> 3910dc400275012fe524aad2fa49704b501341b1
        $admin = $this->user('admin');
        $batch = $this->batch60($admin);
        Http::fake($this->stubs());

        $this->latih($admin)->assertRedirect('/admin/model')->assertSessionHas('success');

        Http::assertSent(fn ($r) => $r->url() === 'http://ml.test/train' && $r['deploy'] === true && $r['split_ratio'] === '80:20'
            && $r['random_state'] === 123 && count($r['records']) === 60 && $r['features'] === ['C1', 'C2'] && $r->hasHeader('X-API-Key', 'kunci')
            && array_keys($r['records'][0]) === ['id', 'C1', 'C2', 'label']);

        $this->assertSame(2, ModelEvaluation::count());
        $this->assertSame(6, ModelEvaluationClass::count());
        $aktif = ModelEvaluation::best()->get();
        $this->assertCount(1, $aktif);
        $this->assertSame('decision_tree', $aktif[0]->nama_model);
        $this->assertSame($batch->id, $aktif[0]->batch_perhitungan_id);
        $this->assertSame(['labels' => ['Layak', 'Dipertimbangkan', 'Tidak Layak'], 'matrix' => [[3, 0, 0], [0, 3, 0], [0, 0, 6]]], $aktif[0]->confusion_matrix);
    }

<<<<<<< HEAD
    public function test_latih_keduanya_memilih_split_terbaik_dan_deploy_ulang(): void
    {
=======
    public function test_latih_keduanya_memilih_split_terbaik_dan_deploy_ulang(): void {
>>>>>>> 3910dc400275012fe524aad2fa49704b501341b1
        $admin = $this->user('admin');
        $this->batch60($admin);
        Http::fake($this->stubs(['ml.test/train' => Http::sequence()
            ->push($this->respons('70:30', 'decision_tree', 0.70, 0.60, false))
            ->push($this->respons('80:20', 'decision_tree', 0.90, 0.60, false))
            ->push($this->respons('80:20', 'decision_tree', 0.90, 0.60, true))]));

        $this->latih($admin, 'keduanya')->assertSessionHas('success');

        Http::assertSentCount(3);
        $dikirim = Http::recorded()->map(fn ($p) => [$p[0]['split_ratio'], $p[0]['deploy']])->values()->all();
        $this->assertSame([['70:30', false], ['80:20', false], ['80:20', true]], $dikirim);
        $this->assertSame(4, ModelEvaluation::count());
        $aktif = ModelEvaluation::best()->get();
        $this->assertCount(1, $aktif);
        $this->assertSame('80:20', $aktif[0]->rasio_split);
        $this->assertSame(1, ModelEvaluation::distinct('run_id')->count('run_id'));
    }

<<<<<<< HEAD
    public function test_latih_ulang_memindahkan_status_aktif(): void
    {
=======
    public function test_latih_ulang_memindahkan_status_aktif(): void {
>>>>>>> 3910dc400275012fe524aad2fa49704b501341b1
        $admin = $this->user('admin');
        $this->batch60($admin);
        Http::fake($this->stubs());
        $this->latih($admin);
        $this->latih($admin);
        $this->assertSame(4, ModelEvaluation::count());
        $this->assertSame(1, ModelEvaluation::best()->count());
    }

<<<<<<< HEAD
    public function test_latih_ditolak_bila_data_kurang_tanpa_memanggil_ml(): void
    {
=======
    public function test_latih_ditolak_bila_data_kurang_tanpa_memanggil_ml(): void {
>>>>>>> 3910dc400275012fe524aad2fa49704b501341b1
        $admin = $this->user('admin');
        $this->batch60($admin);
        config(['ml.min_records' => 100]);
        Http::fake($this->stubs());
        $this->latih($admin)->assertSessionHasErrors('ml');
        Http::assertNothingSent();
        $this->assertSame(0, ModelEvaluation::count());
    }

<<<<<<< HEAD
    public function test_pesan_error_dari_ml_diteruskan_dan_tidak_menyimpan(): void
    {
=======
    public function test_pesan_error_dari_ml_diteruskan_dan_tidak_menyimpan(): void {
>>>>>>> 3910dc400275012fe524aad2fa49704b501341b1
        $admin = $this->user('admin');
        $this->batch60($admin);
        Http::fake($this->stubs(['ml.test/train' => Http::response(['error' => 'kelas_tunggal', 'message' => 'Data hanya memiliki satu kelas.'], 422)]));
        $this->latih($admin)->assertSessionHasErrors(['ml' => 'Data hanya memiliki satu kelas.']);
        $this->assertSame(0, ModelEvaluation::count());
    }

<<<<<<< HEAD
    public function test_latih_saat_ml_mati_tampil_pesan_bukan_error_500(): void
    {
        $admin = $this->user('admin');
        $this->batch60($admin);
        Http::fake(function () {
            throw new ConnectionException('refused');
        });
=======
    public function test_latih_saat_ml_mati_tampil_pesan_bukan_error_500(): void {
        $admin = $this->user('admin');
        $this->batch60($admin);
        Http::fake(function () { throw new ConnectionException('refused'); });
>>>>>>> 3910dc400275012fe524aad2fa49704b501341b1
        $this->latih($admin)->assertSessionHasErrors('ml');
        $this->assertSame(0, ModelEvaluation::count());
    }

<<<<<<< HEAD
    public function test_random_state_wajib_dan_berupa_angka(): void
    {
=======
    public function test_random_state_wajib_dan_berupa_angka(): void {
>>>>>>> 3910dc400275012fe524aad2fa49704b501341b1
        $admin = $this->user('admin');
        $this->batch60($admin);
        Http::fake($this->stubs());
        $this->latih($admin, '80:20', ['random_state' => ''])->assertSessionHasErrors('random_state');
        $this->latih($admin, '80:20', ['random_state' => 'abc'])->assertSessionHasErrors('random_state');
        $this->latih($admin, '60:40')->assertSessionHasErrors('split');
    }

<<<<<<< HEAD
    public function test_kode_kriteria_bentrok_dengan_kolom_label_ditolak(): void
    {
=======
    public function test_kode_kriteria_bentrok_dengan_kolom_label_ditolak(): void {
>>>>>>> 3910dc400275012fe524aad2fa49704b501341b1
        $admin = $this->user('admin');
        $this->batch60($admin, 'label');
        Http::fake($this->stubs());
        $this->latih($admin)->assertSessionHasErrors('ml');
        Http::assertNothingSent();
    }

    // ------------------------------------------------------------------ Mode Pengguna
<<<<<<< HEAD
    public function test_mode_pengguna_sebelum_model_dilatih(): void
    {
        $this->get('/prediksi')->assertOk()->assertSee('belum siap');
    }

    public function test_mode_pengguna_tanpa_login_memprediksi_dan_mencatat_log(): void
    {
=======
    public function test_mode_pengguna_sebelum_model_dilatih(): void {
        $this->get('/prediksi')->assertOk()->assertSee('belum siap');
    }

    public function test_mode_pengguna_tanpa_login_memprediksi_dan_mencatat_log(): void {
>>>>>>> 3910dc400275012fe524aad2fa49704b501341b1
        $admin = $this->user('admin');
        $this->batch60($admin);
        Http::fake($this->stubs());
        $this->latih($admin);
        auth()->logout();

        $this->get('/prediksi')->assertOk()->assertSee('IPK')->assertSee('Penghasilan');

        $skala = Kriteria::with('skalaPenilaians')->get()->mapWithKeys(fn ($k) => [$k->id => $k->skalaPenilaians->first()->id])->all();
        $this->post('/prediksi', ['skala' => $skala])->assertOk()->assertSee('Layak')->assertSee('87.0%');

        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/predict') && $r['values'] == ['C1' => 1, 'C2' => 1]);
        $log = PredictionLog::firstOrFail();
        $this->assertSame('Layak', $log->label_prediksi);
        $this->assertSame(['C1' => 1, 'C2' => 1], array_map('intval', $log->input_values));
        $this->assertSame(ModelEvaluation::best()->value('id'), $log->model_evaluation_id);
        $this->assertNull($log->user_id);
    }

<<<<<<< HEAD
    public function test_mode_pengguna_menolak_skala_kriteria_lain(): void
    {
=======
    public function test_mode_pengguna_menolak_skala_kriteria_lain(): void {
>>>>>>> 3910dc400275012fe524aad2fa49704b501341b1
        $admin = $this->user('admin');
        $this->batch60($admin);
        Http::fake($this->stubs());
        $this->latih($admin);

        [$k1, $k2] = Kriteria::with('skalaPenilaians')->orderBy('urutan')->get()->all();
        $this->post('/prediksi', ['skala' => [$k1->id => $k2->skalaPenilaians->first()->id, $k2->id => $k2->skalaPenilaians->first()->id]])
            ->assertSessionHasErrors("skala.{$k1->id}");
        $this->assertSame(0, PredictionLog::count());
    }

<<<<<<< HEAD
    public function test_mode_pengguna_saat_ml_mati(): void
    {
=======
    public function test_mode_pengguna_saat_ml_mati(): void {
>>>>>>> 3910dc400275012fe524aad2fa49704b501341b1
        $admin = $this->user('admin');
        $this->batch60($admin);
        Http::fake($this->stubs());
        $this->latih($admin);

        $skala = Kriteria::with('skalaPenilaians')->get()->mapWithKeys(fn ($k) => [$k->id => $k->skalaPenilaians->first()->id])->all();
        // stub /predict lama terdaftar lebih dulu (yang pertama cocok menang), jadi ganti seluruh fabrik HTTP
<<<<<<< HEAD
        Http::swap(new Factory);
=======
        Http::swap(new \Illuminate\Http\Client\Factory());
>>>>>>> 3910dc400275012fe524aad2fa49704b501341b1
        Http::fake(['ml.test/predict' => fn () => throw new ConnectionException('refused')]);
        $this->post('/prediksi', ['skala' => $skala])->assertStatus(503)->assertSee('tidak dapat dihubungi');
        $this->assertSame(0, PredictionLog::count());
    }

    // ------------------------------------------------------------------ dashboard, evaluasi, perbandingan
<<<<<<< HEAD
    public function test_ringkasan_evaluasi_dan_detail_tampil(): void
    {
=======
    public function test_ringkasan_evaluasi_dan_detail_tampil(): void {
>>>>>>> 3910dc400275012fe524aad2fa49704b501341b1
        $admin = $this->user('admin');
        $this->batch60($admin);
        Http::fake($this->stubs());
        $this->latih($admin);

        $pimpinan = $this->user('pimpinan');
        $this->actingAs($pimpinan)->get('/pimpinan/ringkasan')->assertOk()->assertSee('Sebaran label')->assertSee('grafikRingkasan');
        $this->actingAs($pimpinan)->get('/pimpinan/ringkasan?label=Layak')->assertOk();
        $this->actingAs($pimpinan)->get('/pimpinan/evaluasi')->assertOk()->assertSee('grafikEvaluasi')->assertSee('Model aktif');

        $e = ModelEvaluation::best()->firstOrFail();
        $this->actingAs($pimpinan)->get("/pimpinan/evaluasi/{$e->id}")->assertOk()
            ->assertSee('Confusion matrix')->assertSee('Pentingnya fitur')->assertSee('M000');   // id 1 = pelamar pertama
    }

<<<<<<< HEAD
    public function test_perbandingan_dengan_narasumber(): void
    {
=======
    public function test_perbandingan_dengan_narasumber(): void {
>>>>>>> 3910dc400275012fe524aad2fa49704b501341b1
        $admin = $this->user('admin');
        $this->batch60($admin);
        Alternatif::orderBy('id')->limit(10)->update(['status_manual_narasumber' => 'Layak']);
        Http::fake($this->stubs());
        $this->latih($admin);

        $resp = $this->actingAs($this->user('pimpinan'))->get('/pimpinan/perbandingan')->assertOk();
        $this->assertSame(10, $resp->viewData('n'));
        $this->assertEquals(100.0, $resp->viewData('persenModel'));   // stub selalu memprediksi "Layak"
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/predict/batch') && count($r['items']) === 10
            && array_keys($r['items'][0]['values']) === ['C1', 'C2']);
    }

<<<<<<< HEAD
    public function test_perbandingan_saat_ml_mati_tidak_error(): void
    {
=======
    public function test_perbandingan_saat_ml_mati_tidak_error(): void {
>>>>>>> 3910dc400275012fe524aad2fa49704b501341b1
        $admin = $this->user('admin');
        $this->batch60($admin);
        Alternatif::orderBy('id')->limit(10)->update(['status_manual_narasumber' => 'Layak']);
        Http::fake($this->stubs());
        $this->latih($admin);

<<<<<<< HEAD
        Http::swap(new Factory);
        Http::fake(function () {
            throw new ConnectionException('refused');
        });
=======
        Http::swap(new \Illuminate\Http\Client\Factory());
        Http::fake(function () { throw new ConnectionException('refused'); });
>>>>>>> 3910dc400275012fe524aad2fa49704b501341b1
        $this->actingAs($this->user('pimpinan'))->get('/pimpinan/perbandingan')->assertOk()->assertSee('tidak dapat dihubungi');
    }
}
