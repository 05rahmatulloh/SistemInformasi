<?php

namespace App\Support;

/** Mencegah CSV/Excel formula injection: teks yang diawali = + - @ diberi tanda petik agar tidak dieksekusi. */
class SelAman
{
    public static function bersihkan(mixed $v): mixed
    {
        if (is_string($v) && preg_match('/^[=+\-@\t\r]/', $v)) {
            return "'".$v;
        }

        return $v;
    }

    public static function baris(array $baris): array
    {
        return array_map(fn ($r) => array_map([self::class, 'bersihkan'], $r), $baris);
    }

    public static function judulSheet(string $s): string
    {
        return mb_substr(preg_replace('/[\\\\\/\?\*\[\]:]/', '-', $s), 0, 31);
    }
}
