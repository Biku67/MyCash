<?php

namespace App\Exceptions;

use Exception;

class SiswaHasTransactionsException extends Exception
{
    /**
     * Exception saat siswa tidak dapat dihapus karena telah memiliki riwayat transaksi kas.
     */
    public function __construct(string $message = 'Siswa tidak dapat dihapus karena masih memiliki riwayat transaksi kas.', int $code = 422)
    {
        parent::__construct($message, $code);
    }
}
