<?php

namespace Tests\Feature;

use App\Services\WpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class KinerjaDanKeamananTest extends TestCase
{
    use BuatDataUji, RefreshDatabase;

    private function jumlahQuery(callable $fn): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $fn();
        $n = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $n;
    }

    public function test_susun_input_wp_tidak_n_plus_1(): void
    {
        $u = $this->user('admin');
        $set = $this->siapkanKriteria();
        $this->isiPelamar($u, $set, 0, 5);
        $kecil = $this->jumlahQuery(fn () => app(WpService::class)->susunInput());
        $this->isiPelamar($u, $set, 5, 60);
        $besar = $this->jumlahQuery(fn () => app(WpService::class)->susunInput());
        $this->assertSame($kecil, $besar, "Jumlah query berubah mengikuti jumlah pelamar ($kecil vs $besar): ada N+1.");
    }

    public function test_perhitungan_wp_60_pelamar_kurang_dari_2_detik(): void
    {
        $u = $this->user('admin');
        $this->isiPelamar($u, $this->siapkanKriteria(), 0, 60);
        $t = microtime(true);
        $this->hitungBatch($u);
        $this->assertLessThan(2.0, microtime(true) - $t);
    }

    public function test_halaman_utama_jumlah_query_tetap(): void
    {
        $admin = $this->user('admin');
        $set = $this->siapkanKriteria();
        $this->isiPelamar($admin, $set, 0, 25);
        $b1 = $this->hitungBatch($admin, 'kecil');
        $this->actingAs($admin);
        $urlKecil = fn ($b) => ['/penilai/alternatif', '/admin/alternatif', "/penilai/wp/{$b->id}", "/pimpinan/ringkasan?batch={$b->id}", "/pimpinan/ekspor/seleksi/csv?batch={$b->id}"];
        $kecil = array_map(fn ($u) => $this->jumlahQuery(fn () => $this->get($u)->assertOk()), $urlKecil($b1));

        $this->isiPelamar($admin, $set, 25, 60);
        $b2 = $this->hitungBatch($admin, 'besar');
        $besar = array_map(fn ($u) => $this->jumlahQuery(fn () => $this->get($u)->assertOk()), $urlKecil($b2));

        $this->assertSame($kecil, $besar, 'Jumlah query halaman bertambah seiring jumlah data (indikasi N+1): '.json_encode([$kecil, $besar]));
    }

    public function test_header_keamanan_terpasang(): void
    {
        $this->get('/login')->assertOk()
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_form_login_memiliki_csrf_dan_password_tidak_bocor(): void
    {
        $this->get('/login')->assertSee('name="_token"', false);
        $u = $this->user('admin');
        $this->assertStringStartsWith('$2y$', $u->getAuthPassword());   // Bcrypt
        $this->assertArrayNotHasKey('password', $u->toArray());
    }
}
