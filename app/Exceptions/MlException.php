<?php

namespace App\Exceptions;

/** Kesalahan dari layanan ML (validasi, model belum ada, dll.). Pesannya aman ditampilkan ke pengguna. */
class MlException extends \RuntimeException
{
    public function __construct(string $message, public string $errorCode = 'ml_error', public int $httpStatus = 500)
    {
        parent::__construct($message);
    }
}
