<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $nama
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 */
class JenisTransaksi extends Model
{
    use HasFactory;

    public const PEMASUKAN = 'pemasukan';
    public const PENGELUARAN = 'pengeluaran';

    protected $table = 'jenis_transaksi';

    protected $fillable = [
        'nama',
    ];

    public function kategori()
    {
        return $this->hasMany(Kategori::class, 'id_jenis_transaksi');
    }

    public function kategoriTransaksi()
    {
        return $this->hasMany(Kategori::class, 'id_jenis_transaksi');
    }

    public function transaksiKas()
    {
        return $this->hasMany(TransaksiKas::class, 'id_jenis_transaksi');
    }

    /**
     * Resolve or create the master JenisTransaksi ID by its nama ('Pemasukan' / 'Pengeluaran' or 'pemasukan' / 'pengeluaran').
     */
    public static function getIdByNama(string $nama): ?int
    {
        $normalized = strtolower(trim($nama));
        $existing = static::whereRaw('LOWER(nama) = ?', [$normalized])->first();
        if ($existing) {
            return $existing->id;
        }

        if (!in_array($normalized, [self::PEMASUKAN, self::PENGELUARAN], true)) {
            return null;
        }

        $record = static::firstOrCreate([
            'nama' => ucfirst($normalized),
        ]);

        return $record->id;
    }

    /**
     * Dapatkan label deskriptif transaksi menggunakan percabangan match.
     */
    public static function getLabel(string $jenis): string
    {
        return match (strtolower(trim($jenis))) {
            self::PEMASUKAN => 'Pemasukan Kas',
            self::PENGELUARAN => 'Pengeluaran Kas',
            default => 'Transaksi Kas',
        };
    }

    /**
     * Dapatkan styling CSS badge menggunakan percabangan match.
     */
    public static function getBadgeClass(string $jenis): string
    {
        return match (strtolower(trim($jenis))) {
            self::PEMASUKAN => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            self::PENGELUARAN => 'bg-rose-50 text-rose-700 border-rose-200',
            default => 'bg-slate-50 text-slate-700 border-slate-200',
        };
    }

    /**
     * Dapatkan nama icon Material Symbols menggunakan percabangan match.
     */
    public static function getIcon(string $jenis): string
    {
        return match (strtolower(trim($jenis))) {
            self::PEMASUKAN => 'arrow_downward',
            self::PENGELUARAN => 'arrow_upward',
            default => 'swap_horiz',
        };
    }

    /**
     * Alias of getIdByNama for backward compatibility.
     */
    public static function getIdByKode(string $kode): ?int
    {
        return static::getIdByNama($kode);
    }
}
