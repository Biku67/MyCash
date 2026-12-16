<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $kode_kelas
 * @property int $id_bendahara
 * @property int $id_kategori
 * @property int|null $id_jenis_transaksi
 * @property string $jenis_transaksi
 * @property float $total_nominal
 * @property \Illuminate\Support\Carbon $tanggal_transaksi
 * @property string|null $keterangan
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 */
class TransaksiKas extends Model
{
    use HasFactory;

    protected $table = 'transaksi_kas';

    protected $fillable = [
        'kode_kelas',
        'id_bendahara',
        'id_kategori',
        'id_jenis_transaksi',
        'jenis_transaksi',
        'total_nominal',
        'tanggal_transaksi',
        'keterangan',
    ];

    protected $casts = [
        'tanggal_transaksi' => 'date',
        'total_nominal' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::saving(function (TransaksiKas $tx) {
            if ($tx->isDirty('id_jenis_transaksi') && !empty($tx->id_jenis_transaksi)) {
                $nama = JenisTransaksi::where('id', $tx->id_jenis_transaksi)->value('nama');
                if ($nama) {
                    $tx->attributes['jenis_transaksi'] = strtolower($nama);
                }
            } elseif (!empty($tx->attributes['jenis_transaksi']) && (empty($tx->id_jenis_transaksi) || $tx->isDirty('jenis_transaksi'))) {
                $tx->attributes['id_jenis_transaksi'] = JenisTransaksi::getIdByNama($tx->attributes['jenis_transaksi']);
            }
        });
    }

    public function setIdJenisTransaksiAttribute($value): void
    {
        $this->attributes['id_jenis_transaksi'] = $value;
        if ($value && empty($this->attributes['jenis_transaksi'])) {
            $nama = JenisTransaksi::where('id', $value)->value('nama');
            if ($nama) {
                $this->attributes['jenis_transaksi'] = strtolower($nama);
            }
        }
    }

    public function getAttribute($key)
    {
        if ($key === 'jenis_transaksi') {
            $val = parent::getAttribute('jenis_transaksi');
            if (!empty($val)) {
                return $val;
            }
            if (!empty($this->attributes['id_jenis_transaksi']) && $this->jenisTransaksi) {
                return strtolower($this->jenisTransaksi->nama);
            }
            return $val;
        }

        return parent::getAttribute($key);
    }

    public function jenisTransaksi()
    {
        return $this->belongsTo(JenisTransaksi::class, 'id_jenis_transaksi');
    }

    public function kelas()
    {
        return $this->belongsTo(Kelas::class, 'kode_kelas', 'kode_kelas');
    }

    public function bendahara()
    {
        return $this->belongsTo(Bendahara::class, 'id_bendahara');
    }

    public function kategori()
    {
        return $this->belongsTo(Kategori::class, 'id_kategori');
    }

    public function detailTransaksi()
    {
        return $this->hasMany(DetailTransaksiKas::class, 'id_transaksi_kas');
    }

    public function rincian()
    {
        return $this->hasMany(DetailTransaksiKas::class, 'id_transaksi_kas');
    }

    public function scopePemasukan($query)
    {
        return $query->where(function ($q) {
            $q->where('jenis_transaksi', JenisTransaksi::PEMASUKAN)
              ->orWhereHas('jenisTransaksi', fn ($jq) => $jq->whereRaw('LOWER(nama) = ?', [JenisTransaksi::PEMASUKAN]));
        });
    }

    public function scopePengeluaran($query)
    {
        return $query->where(function ($q) {
            $q->where('jenis_transaksi', JenisTransaksi::PENGELUARAN)
              ->orWhereHas('jenisTransaksi', fn ($jq) => $jq->whereRaw('LOWER(nama) = ?', [JenisTransaksi::PENGELUARAN]));
        });
    }

    /**
     * Dapatkan format badge HTML menggunakan percabangan modern match.
     */
    public function getBadgeHtml(): string
    {
        return match ($this->jenis_transaksi) {
            JenisTransaksi::PEMASUKAN => '<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200"><span class="material-symbols-outlined text-[14px]">arrow_downward</span>Pemasukan</span>',
            JenisTransaksi::PENGELUARAN => '<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200"><span class="material-symbols-outlined text-[14px]">arrow_upward</span>Pengeluaran</span>',
            default => '<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-50 text-slate-700 border border-slate-200">Lainnya</span>',
        };
    }
}
