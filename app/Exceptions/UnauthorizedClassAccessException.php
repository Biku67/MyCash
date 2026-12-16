<?php

namespace App\Exceptions;

use Exception;

class UnauthorizedClassAccessException extends Exception
{
    /**
     * Exception saat pengguna mencoba mengakses data kelas yang bukan wewenangnya.
     */
    public function __construct(string $message = 'Akses ditolak. Anda tidak memiliki otorisasi untuk mengakses data kelas ini.', int $code = 403)
    {
        parent::__construct($message, $code);
    }
}
