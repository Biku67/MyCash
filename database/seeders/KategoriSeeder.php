<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\JenisTransaksi;
use App\Models\Kategori;

class KategoriSeeder extends Seeder
{
    public function run(): void
    {
        $pemasukanId = JenisTransaksi::getIdByKode(JenisTransaksi::PEMASUKAN);
        $pengeluaranId = JenisTransaksi::getIdByKode(JenisTransaksi::PENGELUARAN);

        $categories = [
            ['nama_kategori' => 'Uang Kas', 'tipe' => 'pemasukan', 'id_jenis_transaksi' => $pemasukanId],
            ['nama_kategori' => 'Pemasukan Lainnya', 'tipe' => 'pemasukan', 'id_jenis_transaksi' => $pemasukanId],
            ['nama_kategori' => 'Pembelian ATK', 'tipe' => 'pengeluaran', 'id_jenis_transaksi' => $pengeluaranId],
            ['nama_kategori' => 'Kegiatan Kelas', 'tipe' => 'pengeluaran', 'id_jenis_transaksi' => $pengeluaranId],
            ['nama_kategori' => 'Operasional Kelas', 'tipe' => 'pengeluaran', 'id_jenis_transaksi' => $pengeluaranId],
            ['nama_kategori' => 'Pengeluaran Lainnya', 'tipe' => 'pengeluaran', 'id_jenis_transaksi' => $pengeluaranId],
        ];

        foreach ($categories as $cat) {
            Kategori::updateOrCreate(['nama_kategori' => $cat['nama_kategori']], $cat);
        }
    }
}
