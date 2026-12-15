<?php

namespace App\Exceptions;

/** Layanan Python tidak dapat dihubungi (mati / timeout). Dipakai untuk graceful fallback. */
class MlUnavailableException extends MlException
{
    public function __construct(string $message = 'Layanan prediksi (Python ML) tidak dapat dihubungi. Pastikan layanan berjalan, lalu coba lagi.')
    {
        parent::__construct($message, 'ml_unavailable', 503);
    }
}
