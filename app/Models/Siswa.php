<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property int $user_id
 * @property string $kode_kelas
 * @property string $nama
 * @property string $nis
 * @property string|null $no_hp
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\User $user
 * @property-read \App\Models\Kelas $kelas
 * @property-read \App\Models\Bendahara|null $bendahara
 */
class Siswa extends Model
{
    use HasFactory;

    protected $table = 'siswa';

    protected $fillable = [
        'user_id',
        'kode_kelas',
        'nama',
        'nis',
        'no_hp',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function kelas()
    {
        return $this->belongsTo(Kelas::class, 'kode_kelas', 'kode_kelas');
    }

    public function detailTransaksiKas()
    {
        return $this->hasMany(DetailTransaksiKas::class, 'id_siswa');
    }

    public function pengumumanPenerima()
    {
        return $this->hasMany(PengumumanPenerima::class, 'id_siswa');
    }

    public function bendahara()
    {
        return $this->hasOne(Bendahara::class, 'user_id', 'user_id');
    }

    public function isBendahara(): bool
    {
        return (bool) ($this->bendahara && $this->bendahara->is_active);
    }
}
