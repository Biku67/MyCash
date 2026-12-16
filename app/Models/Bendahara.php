<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $user_id
 * @property int|null $id_siswa
 * @property string $kode_kelas
 * @property string $nama
 * @property string $nis
 * @property string|null $no_hp
 * @property bool $is_active
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\User $user
 * @property-read \App\Models\Siswa|null $siswa
 * @property-read \App\Models\Kelas $kelas
 */
class Bendahara extends Model
{
    use HasFactory;

    protected $table = 'bendahara';

    protected $fillable = [
        'user_id',
        'id_siswa',
        'kode_kelas',
        'nama',
        'nis',
        'no_hp',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function siswa()
    {
        return $this->belongsTo(Siswa::class, 'id_siswa');
    }

    public function kelas()
    {
        return $this->belongsTo(Kelas::class, 'kode_kelas', 'kode_kelas');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function transaksiKas()
    {
        return $this->hasMany(TransaksiKas::class, 'id_bendahara');
    }

    public function pengumuman()
    {
        return $this->hasMany(Pengumuman::class, 'id_bendahara');
    }
}
