<?php
<<<<<<< HEAD

namespace App\Exceptions;

/** Layanan Python tidak dapat dihubungi (mati / timeout). Dipakai untuk graceful fallback. */
class MlUnavailableException extends MlException
{
    public function __construct(string $message = 'Layanan prediksi (Python ML) tidak dapat dihubungi. Pastikan layanan berjalan, lalu coba lagi.')
    {
=======
namespace App\Exceptions;

/** Layanan Python tidak dapat dihubungi (mati / timeout). Dipakai untuk graceful fallback. */
class MlUnavailableException extends MlException {
    public function __construct(string $message = 'Layanan prediksi (Python ML) tidak dapat dihubungi. Pastikan layanan berjalan, lalu coba lagi.') {
>>>>>>> 3910dc400275012fe524aad2fa49704b501341b1
        parent::__construct($message, 'ml_unavailable', 503);
    }
}
