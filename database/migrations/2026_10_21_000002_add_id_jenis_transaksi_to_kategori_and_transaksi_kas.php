<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Tambahkan kolom id_jenis_transaksi pada tabel kategori & transaksi_kas
        Schema::table('kategori', function (Blueprint $table) {
            $table->unsignedBigInteger('id_jenis_transaksi')->nullable()->after('id');
            $table->foreign('id_jenis_transaksi')
                ->references('id')
                ->on('jenis_transaksi')
                ->onDelete('restrict');
        });

        Schema::table('transaksi_kas', function (Blueprint $table) {
            $table->unsignedBigInteger('id_jenis_transaksi')->nullable()->after('id_kategori');
            $table->foreign('id_jenis_transaksi')
                ->references('id')
                ->on('jenis_transaksi')
                ->onDelete('restrict');
        });

        // 2. Pastikan data referensi master tersedia sebelum backfill
        $now = now();
        DB::table('jenis_transaksi')->updateOrInsert(
            ['nama' => 'Pemasukan'],
            ['created_at' => $now, 'updated_at' => $now]
        );
        DB::table('jenis_transaksi')->updateOrInsert(
            ['nama' => 'Pengeluaran'],
            ['created_at' => $now, 'updated_at' => $now]
        );

        $pemasukanId = DB::table('jenis_transaksi')->whereRaw('LOWER(nama) = ?', ['pemasukan'])->value('id');
        $pengeluaranId = DB::table('jenis_transaksi')->whereRaw('LOWER(nama) = ?', ['pengeluaran'])->value('id');

        // 3. Backfill otomatis untuk kategori & transaksi_kas yang sudah ada
        if ($pemasukanId) {
            DB::table('kategori')
                ->where('tipe', 'pemasukan')
                ->whereNull('id_jenis_transaksi')
                ->update(['id_jenis_transaksi' => $pemasukanId]);

            DB::table('transaksi_kas')
                ->where('jenis_transaksi', 'pemasukan')
                ->whereNull('id_jenis_transaksi')
                ->update(['id_jenis_transaksi' => $pemasukanId]);
        }

        if ($pengeluaranId) {
            DB::table('kategori')
                ->where('tipe', 'pengeluaran')
                ->whereNull('id_jenis_transaksi')
                ->update(['id_jenis_transaksi' => $pengeluaranId]);

            DB::table('transaksi_kas')
                ->where('jenis_transaksi', 'pengeluaran')
                ->whereNull('id_jenis_transaksi')
                ->update(['id_jenis_transaksi' => $pengeluaranId]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transaksi_kas', function (Blueprint $table) {
            $table->dropForeign(['id_jenis_transaksi']);
            $table->dropColumn('id_jenis_transaksi');
        });

        Schema::table('kategori', function (Blueprint $table) {
            $table->dropForeign(['id_jenis_transaksi']);
            $table->dropColumn('id_jenis_transaksi');
        });
    }
};
