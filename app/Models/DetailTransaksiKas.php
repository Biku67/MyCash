<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $id_transaksi_kas
 * @property int $id_siswa
 * @property string $periode
 * @property float $nominal
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\TransaksiKas $transaksiKas
 * @property-read \App\Models\Siswa $siswa
 */
class DetailTransaksiKas extends Model
{
    use HasFactory;

    protected $table = 'detail_transaksi_kas';

    protected $fillable = [
        'id_transaksi_kas',
        'id_siswa',
        'periode',
        'nominal',
    ];

    protected $casts = [
        'nominal' => 'decimal:2',
    ];

    public function transaksiKas()
    {
        return $this->belongsTo(TransaksiKas::class, 'id_transaksi_kas');
    }

    public function siswa()
    {
        return $this->belongsTo(Siswa::class, 'id_siswa');
    }
}
