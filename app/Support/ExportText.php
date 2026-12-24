<?php

namespace App\Support;

/**
 * Cegah formula/CSV injection pada ekspor Excel.
 *
 * PhpSpreadsheet mengubah string yang diawali "=" menjadi formula, sehingga teks
 * yang berasal dari user (keterangan, nama, NIS, dll.) bisa dieksekusi Excel saat
 * file dibuka. Prefiks apostrof memaksa sel tetap bertipe string.
 */
class ExportText
{
    public static function safe(mixed $value): mixed
    {
        if (!is_string($value) || $value === '') {
            return $value;
        }

        return in_array($value[0], ['=', '+', '-', '@', "\t", "\r", "\n"], true)
            ? "'" . $value
            : $value;
    }
}
