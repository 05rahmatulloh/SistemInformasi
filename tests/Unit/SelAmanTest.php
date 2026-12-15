<?php

namespace Tests\Unit;

use App\Support\SelAman;
use PHPUnit\Framework\TestCase;

class SelAmanTest extends TestCase
{
    public function test_teks_berawalan_rumus_diberi_petik(): void
    {
        foreach (['=1+1', '+cmd', '-2+3', '@SUM(A1)'] as $v) {
            $this->assertSame("'".$v, SelAman::bersihkan($v));
        }
    }

    public function test_nilai_biasa_tidak_berubah(): void
    {
        $this->assertSame('Ani', SelAman::bersihkan('Ani'));
        $this->assertSame(-5, SelAman::bersihkan(-5));
        $this->assertSame(0.25, SelAman::bersihkan(0.25));
        $this->assertNull(SelAman::bersihkan(null));
    }

    public function test_judul_sheet_aman(): void
    {
        $j = SelAman::judulSheet('Laporan/2026: [a]?*'.str_repeat('x', 40));
        $this->assertLessThanOrEqual(31, mb_strlen($j));
        $this->assertDoesNotMatchRegularExpression('/[\\\\\/\?\*\[\]:]/', $j);
    }
}
