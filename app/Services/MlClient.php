<?php
<<<<<<< HEAD

namespace App\Services;

use App\Exceptions\MlException;
use App\Exceptions\MlUnavailableException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class MlClient
{
    private function http(?int $timeout = null): PendingRequest
    {
=======
namespace App\Services;

use App\Exceptions\{MlException, MlUnavailableException};
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\{Cache, Http};

class MlClient {
    private function http(?int $timeout = null): PendingRequest {
>>>>>>> 3910dc400275012fe524aad2fa49704b501341b1
        return Http::baseUrl(rtrim(config('ml.base_url'), '/'))
            ->withHeaders(['X-API-Key' => (string) config('ml.api_key')])
            ->acceptJson()->asJson()
            ->connectTimeout(3)
            ->timeout($timeout ?? config('ml.timeout'));
    }

    /** @throws MlException|MlUnavailableException */
<<<<<<< HEAD
    private function kirim(string $method, string $path, array $data = [], ?int $timeout = null): array
    {
        try {
            $r = $method === 'get' ? $this->http($timeout)->get($path) : $this->http($timeout)->post($path, $data);
        } catch (ConnectionException) {
            throw new MlUnavailableException;   // mati / timeout / DNS: jangan sampai jadi halaman error 500
        }
        if ($r->successful()) {
            return $r->json() ?? [];
        }

        $b = $r->json();
        $pesan = is_array($b) && isset($b['message']) ? $b['message'] : 'Layanan ML mengembalikan kesalahan (HTTP '.$r->status().').';
        if ($r->status() === 401) {
            $pesan = 'API key ML tidak cocok. Samakan ML_API_KEY di Laravel dan layanan Python.';
        }
=======
    private function kirim(string $method, string $path, array $data = [], ?int $timeout = null): array {
        try {
            $r = $method === 'get' ? $this->http($timeout)->get($path) : $this->http($timeout)->post($path, $data);
        } catch (ConnectionException) {
            throw new MlUnavailableException();   // mati / timeout / DNS: jangan sampai jadi halaman error 500
        }
        if ($r->successful()) return $r->json() ?? [];

        $b = $r->json();
        $pesan = is_array($b) && isset($b['message']) ? $b['message'] : 'Layanan ML mengembalikan kesalahan (HTTP '.$r->status().').';
        if ($r->status() === 401) $pesan = 'API key ML tidak cocok. Samakan ML_API_KEY di Laravel dan layanan Python.';
>>>>>>> 3910dc400275012fe524aad2fa49704b501341b1
        throw new MlException($pesan, is_array($b) ? ($b['error'] ?? 'ml_error') : 'ml_error', $r->status());
    }

    /** Status untuk dashboard admin; di-cache 30 detik agar tidak membebani layanan. Tidak pernah melempar exception. */
<<<<<<< HEAD
    public function status(): array
    {
=======
    public function status(): array {
>>>>>>> 3910dc400275012fe524aad2fa49704b501341b1
        return Cache::remember('ml.status', 30, function () {
            try {
                $d = $this->kirim('get', '/health', [], 2);
                $siap = (bool) ($d['model_loaded'] ?? false);
<<<<<<< HEAD

                return ['ok' => true, 'model_loaded' => $siap,
                    'message' => $siap ? 'Layanan ML aktif, model siap dipakai.' : 'Layanan ML aktif, tetapi model belum dilatih.'];
=======
                return ['ok' => true, 'model_loaded' => $siap,
                        'message' => $siap ? 'Layanan ML aktif, model siap dipakai.' : 'Layanan ML aktif, tetapi model belum dilatih.'];
>>>>>>> 3910dc400275012fe524aad2fa49704b501341b1
            } catch (MlException $e) {
                return ['ok' => false, 'model_loaded' => false, 'message' => $e->getMessage()];
            }
        });
    }

<<<<<<< HEAD
    public function lupakanStatus(): void
    {
        Cache::forget('ml.status');
    }

    public function train(array $payload): array
    {
        $hasil = $this->kirim('post', '/train', $payload, config('ml.train_timeout'));
        $this->lupakanStatus();

        return $hasil;
    }

    public function predict(array $values): array
    {
        return $this->kirim('post', '/predict', ['values' => $values]);
    }

    /** @param array<int,array{id:int|string,values:array}> $items */
    public function predictBatch(array $items): array
    {
        return $this->kirim('post', '/predict/batch', ['items' => $items], 15);
    }
=======
    public function lupakanStatus(): void { Cache::forget('ml.status'); }

    public function train(array $payload): array {
        $hasil = $this->kirim('post', '/train', $payload, config('ml.train_timeout'));
        $this->lupakanStatus();
        return $hasil;
    }

    public function predict(array $values): array { return $this->kirim('post', '/predict', ['values' => $values]); }

    /** @param array<int,array{id:int|string,values:array}> $items */
    public function predictBatch(array $items): array { return $this->kirim('post', '/predict/batch', ['items' => $items], 15); }
>>>>>>> 3910dc400275012fe524aad2fa49704b501341b1
}
