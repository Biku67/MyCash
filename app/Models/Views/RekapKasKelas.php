<?php

namespace App\Models\Views;

use Illuminate\Database\Eloquent\Model;

/**
 * Model Read-Only yang memetakan database view v_rekap_kas_kelas.
 *
 * @property string $kode_kelas
 * @property string $nama_kelas
 * @property float $total_pemasukan
 * @property float $total_pengeluaran
 * @property float $saldo_kas
 * @property int $total_transaksi
 */
class RekapKasKelas extends Model
{
    protected $table = 'v_rekap_kas_kelas';
    public $timestamps = false;
    protected $primaryKey = 'kode_kelas';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $casts = [
        'total_pemasukan' => 'decimal:2',
        'total_pengeluaran' => 'decimal:2',
        'saldo_kas' => 'decimal:2',
        'total_transaksi' => 'integer',
    ];
}
