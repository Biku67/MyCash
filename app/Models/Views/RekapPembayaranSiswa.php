<?php

namespace App\Models\Views;

use Illuminate\Database\Eloquent\Model;

/**
 * Model Read-Only yang memetakan database view v_rekap_pembayaran_siswa.
 *
 * @property int $id_siswa
 * @property string $nama_siswa
 * @property string $nis
 * @property string $kode_kelas
 * @property string $nama_kelas
 * @property float $total_iuran_dibayar
 * @property int $jumlah_transaksi_iuran
 */
class RekapPembayaranSiswa extends Model
{
    protected $table = 'v_rekap_pembayaran_siswa';
    public $timestamps = false;
    protected $primaryKey = 'id_siswa';

    protected $casts = [
        'total_iuran_dibayar' => 'decimal:2',
        'jumlah_transaksi_iuran' => 'integer',
    ];
}
