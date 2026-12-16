<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int|null $id_jenis_transaksi
 * @property string $nama_kategori
 * @property string $tipe
 * @property string|null $kode_kelas
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 */
class Kategori extends Model
{
    use HasFactory;

    protected $table = 'kategori';

    protected $fillable = [
        'id_jenis_transaksi',
        'nama_kategori',
        'tipe',
        'kode_kelas',
    ];

    protected static function booted(): void
    {
        static::saving(function (Kategori $kategori) {
            if ($kategori->isDirty('id_jenis_transaksi') && !empty($kategori->id_jenis_transaksi)) {
                $nama = JenisTransaksi::where('id', $kategori->id_jenis_transaksi)->value('nama');
                if ($nama) {
                    $kategori->attributes['tipe'] = strtolower($nama);
                }
            } elseif (!empty($kategori->attributes['tipe']) && (empty($kategori->id_jenis_transaksi) || $kategori->isDirty('tipe'))) {
                $kategori->attributes['id_jenis_transaksi'] = JenisTransaksi::getIdByNama($kategori->attributes['tipe']);
            }
        });
    }

    public function setIdJenisTransaksiAttribute($value): void
    {
        $this->attributes['id_jenis_transaksi'] = $value;
        if ($value && empty($this->attributes['tipe'])) {
            $nama = JenisTransaksi::where('id', $value)->value('nama');
            if ($nama) {
                $this->attributes['tipe'] = strtolower($nama);
            }
        }
    }

    public function getTipeAttribute($value): ?string
    {
        if (!empty($value)) {
            return $value;
        }

        if (!empty($this->attributes['id_jenis_transaksi']) && $this->jenisTransaksi) {
            return strtolower($this->jenisTransaksi->nama);
        }

        return $value;
    }

    public function jenisTransaksi()
    {
        return $this->belongsTo(JenisTransaksi::class, 'id_jenis_transaksi');
    }

    public function kelas()
    {
        return $this->belongsTo(Kelas::class, 'kode_kelas', 'kode_kelas');
    }

    public function transaksiKas()
    {
        return $this->hasMany(TransaksiKas::class, 'id_kategori');
    }

    public function scopeForClass($query, ?string $kodeKelas = null)
    {
        return $query->where(function ($q) use ($kodeKelas) {
            $q->whereNull('kode_kelas');
            if (!empty($kodeKelas)) {
                $q->orWhere('kode_kelas', $kodeKelas);
            }
        });
    }

    public function scopePemasukan($query)
    {
        return $query->where(function ($q) {
            $q->where('tipe', JenisTransaksi::PEMASUKAN)
              ->orWhereHas('jenisTransaksi', fn ($jq) => $jq->whereRaw('LOWER(nama) = ?', [JenisTransaksi::PEMASUKAN]));
        });
    }

    public function scopePengeluaran($query)
    {
        return $query->where(function ($q) {
            $q->where('tipe', JenisTransaksi::PENGELUARAN)
              ->orWhereHas('jenisTransaksi', fn ($jq) => $jq->whereRaw('LOWER(nama) = ?', [JenisTransaksi::PENGELUARAN]));
        });
    }

    public function isCustom(): bool
    {
        return !empty($this->kode_kelas);
    }
}
