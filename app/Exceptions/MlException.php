<?php
<<<<<<< HEAD

namespace App\Exceptions;

/** Kesalahan dari layanan ML (validasi, model belum ada, dll.). Pesannya aman ditampilkan ke pengguna. */
class MlException extends \RuntimeException
{
    public function __construct(string $message, public string $errorCode = 'ml_error', public int $httpStatus = 500)
    {
=======
namespace App\Exceptions;

/** Kesalahan dari layanan ML (validasi, model belum ada, dll.). Pesannya aman ditampilkan ke pengguna. */
class MlException extends \RuntimeException {
    public function __construct(string $message, public string $errorCode = 'ml_error', public int $httpStatus = 500) {
>>>>>>> 3910dc400275012fe524aad2fa49704b501341b1
        parent::__construct($message);
    }
}
