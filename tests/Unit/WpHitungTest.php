<?php
namespace Tests\Unit;

use App\Services\WpService;
use PHPUnit\Framework\TestCase;

class WpHitungTest extends TestCase {
    private function kri(float $w1 = 2, float $w2 = 2): array {
        return [
            ['id' => 1, 'kode' => 'C1', 'nama' => 'A', 'jenis' => 'benefit', 'bobot' => $w1],
            ['id' => 2, 'kode' => 'C2', 'nama' => 'B', 'jenis' => 'cost', 'bobot' => $w2],
        ];
    }

    public function test_contoh_yang_bisa_dihitung_tangan(): void {
        // W = (0.5, 0.5); S_A = 4^0.5 * 1^-0.5 = 2 ; S_B = 1^0.5 * 4^-0.5 = 0.5 ; V = 0.8 dan 0.2
        $r = (new WpService)->hitung($this->kri(), [
            ['id' => 10, 'nim' => 'A', 'nama' => 'A', 'x' => [1 => 4, 2 => 1]],
            ['id' => 11, 'nim' => 'B', 'nama' => 'B', 'x' => [1 => 1, 2 => 4]],
        ]);
        [$a, $b] = $r['alternatifs'];
        $this->assertEqualsWithDelta(0.5, $r['kriterias'][0]['W'], 1e-12);
        $this->assertEqualsWithDelta(-0.5, $r['kriterias'][1]['pangkat'], 1e-12);
        $this->assertEqualsWithDelta(2.0, $a['S'], 1e-12);
        $this->assertEqualsWithDelta(0.5, $b['S'], 1e-12);
        $this->assertEqualsWithDelta(0.8, $a['V'], 1e-12);
        $this->assertEqualsWithDelta(0.2, $b['V'], 1e-12);
        $this->assertSame([1, 2], [$a['peringkat'], $b['peringkat']]);
    }

    public function test_bobot_tidak_harus_berjumlah_satu_dan_V_berjumlah_satu(): void {
        $r = (new WpService)->hitung($this->kri(30, 10), [
            ['id' => 1, 'nim' => 'A', 'nama' => 'A', 'x' => [1 => 3, 2 => 2]],
            ['id' => 2, 'nim' => 'B', 'nama' => 'B', 'x' => [1 => 5, 2 => 4]],
            ['id' => 3, 'nim' => 'C', 'nama' => 'C', 'x' => [1 => 1, 2 => 5]],
        ]);
        $this->assertEqualsWithDelta(1.0, array_sum(array_column($r['kriterias'], 'W')), 1e-12);
        $this->assertEqualsWithDelta(1.0, array_sum(array_column($r['alternatifs'], 'V')), 1e-12);
    }

    public function test_nilai_sama_berbagi_peringkat(): void {
        $r = (new WpService)->hitung($this->kri(), [
            ['id' => 1, 'nim' => 'A', 'nama' => 'A', 'x' => [1 => 3, 2 => 3]],
            ['id' => 2, 'nim' => 'B', 'nama' => 'B', 'x' => [1 => 3, 2 => 3]],
            ['id' => 3, 'nim' => 'C', 'nama' => 'C', 'x' => [1 => 1, 2 => 5]],
        ]);
        $this->assertSame([1, 1, 3], array_column($r['alternatifs'], 'peringkat'));
    }

    public function test_nilai_nol_atau_hilang_ditolak(): void {
        $this->expectException(\InvalidArgumentException::class);
        (new WpService)->hitung($this->kri(), [['id' => 1, 'nim' => 'A', 'nama' => 'A', 'x' => [1 => 0, 2 => 1]]]);
    }
}
