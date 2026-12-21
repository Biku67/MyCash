<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Indeks komposit untuk query yang paling sering dipanggil:
     * - laporan: filter kode_kelas + rentang tanggal_transaksi
     * - alokasi iuran: SUM per (id_siswa, periode) dengan batas last_reset_at
     * - badge notifikasi: log belum dibaca per kelas, urut terbaru
     */
    public function up(): void
    {
        Schema::table('transaksi_kas', function (Blueprint $table) {
            $table->index(['kode_kelas', 'tanggal_transaksi'], 'transaksi_kas_kelas_tanggal_index');
        });

        Schema::table('detail_transaksi_kas', function (Blueprint $table) {
            $table->index(['id_siswa', 'periode', 'created_at'], 'detail_kas_siswa_periode_index');
        });

        Schema::table('log_transaksi_kas', function (Blueprint $table) {
            $table->index(['kode_kelas', 'is_read', 'created_at'], 'log_kas_kelas_belum_dibaca_index');
        });
    }

    public function down(): void
    {
        Schema::table('log_transaksi_kas', function (Blueprint $table) {
            $table->dropIndex('log_kas_kelas_belum_dibaca_index');
        });

        Schema::table('detail_transaksi_kas', function (Blueprint $table) {
            $table->dropIndex('detail_kas_siswa_periode_index');
        });

        Schema::table('transaksi_kas', function (Blueprint $table) {
            $table->dropIndex('transaksi_kas_kelas_tanggal_index');
        });
    }
};
