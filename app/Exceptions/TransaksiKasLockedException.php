<?php

namespace App\Exceptions;

use Exception;

class TransaksiKasLockedException extends Exception
{
    /**
     * Exception saat transaksi kas telah terkunci atau tidak dapat diubah/dihapus.
     */
    public function __construct(string $message = 'Transaksi ini telah terkunci dan tidak dapat diubah atau dihapus.', int $code = 403)
    {
        parent::__construct($message, $code);
    }
}
