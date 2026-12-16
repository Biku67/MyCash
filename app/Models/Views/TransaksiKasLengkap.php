<?php

namespace App\Models\Views;

use Illuminate\Database\Eloquent\Model;

/**
 * Model Read-Only yang memetakan database view v_transaksi_kas_lengkap.
 *
 * @property int $id_transaksi
 * @property string $kode_kelas
 * @property string $nama_kelas
 * @property string $tanggal_transaksi
 * @property string $jenis_transaksi
 * @property string|null $nama_jenis_transaksi
 * @property string $nama_kategori
 * @property float $total_nominal
 * @property string|null $keterangan
 * @property string $nama_bendahara
 * @property string|null $created_at
 */
class TransaksiKasLengkap extends Model
{
    protected $table = 'v_transaksi_kas_lengkap';
    public $timestamps = false;
    protected $primaryKey = 'id_transaksi';

    protected $casts = [
        'total_nominal' => 'decimal:2',
        'tanggal_transaksi' => 'date',
    ];

    public function scopeForClass($query, string $kodeKelas)
    {
        return $query->where('kode_kelas', $kodeKelas);
    }
}
