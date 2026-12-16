<?php

namespace App\Exceptions;

use Exception;

class SaldoKasTidakCukupException extends Exception
{
    /**
     * Exception saat pengeluaran kas melebihi saldo kas kelas yang tersedia.
     */
    public function __construct(string $message = 'Saldo kas tidak mencukupi untuk melakukan transaksi pengeluaran ini.', int $code = 422)
    {
        parent::__construct($message, $code);
    }
}
