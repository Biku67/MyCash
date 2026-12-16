<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Creates database SQL views for financial aggregation and reporting.
     */
    public function up(): void
    {
        // 1. View Rekap Kas per Kelas
        DB::statement("DROP VIEW IF EXISTS v_rekap_kas_kelas");
        DB::statement("
            CREATE VIEW v_rekap_kas_kelas AS
            SELECT 
                k.kode_kelas,
                k.nama_kelas,
                COALESCE(SUM(CASE WHEN tk.jenis_transaksi = 'pemasukan' THEN tk.total_nominal ELSE 0 END), 0) AS total_pemasukan,
                COALESCE(SUM(CASE WHEN tk.jenis_transaksi = 'pengeluaran' THEN tk.total_nominal ELSE 0 END), 0) AS total_pengeluaran,
                (COALESCE(SUM(CASE WHEN tk.jenis_transaksi = 'pemasukan' THEN tk.total_nominal ELSE 0 END), 0) - 
                 COALESCE(SUM(CASE WHEN tk.jenis_transaksi = 'pengeluaran' THEN tk.total_nominal ELSE 0 END), 0)) AS saldo_kas,
                COUNT(tk.id) AS total_transaksi
            FROM kelas k
            LEFT JOIN transaksi_kas tk ON k.kode_kelas = tk.kode_kelas
            GROUP BY k.kode_kelas, k.nama_kelas
        ");

        // 2. View Rekap Pembayaran Iuran per Siswa
        DB::statement("DROP VIEW IF EXISTS v_rekap_pembayaran_siswa");
        DB::statement("
            CREATE VIEW v_rekap_pembayaran_siswa AS
            SELECT 
                s.id AS id_siswa,
                s.nama AS nama_siswa,
                s.nis,
                s.kode_kelas,
                k.nama_kelas,
                COALESCE(SUM(dtk.nominal), 0) AS total_iuran_dibayar,
                COUNT(dtk.id) AS jumlah_transaksi_iuran
            FROM siswa s
            JOIN kelas k ON s.kode_kelas = k.kode_kelas
            LEFT JOIN detail_transaksi_kas dtk ON s.id = dtk.id_siswa
            GROUP BY s.id, s.nama, s.nis, s.kode_kelas, k.nama_kelas
        ");

        // 3. View Transaksi Kas Lengkap (Denormalized)
        DB::statement("DROP VIEW IF EXISTS v_transaksi_kas_lengkap");
        DB::statement("
            CREATE VIEW v_transaksi_kas_lengkap AS
            SELECT 
                tk.id AS id_transaksi,
                tk.kode_kelas,
                k.nama_kelas,
                tk.tanggal_transaksi,
                tk.jenis_transaksi,
                jt.nama AS nama_jenis_transaksi,
                kat.nama_kategori,
                tk.total_nominal,
                tk.keterangan,
                b.nama AS nama_bendahara,
                tk.created_at
            FROM transaksi_kas tk
            JOIN kelas k ON tk.kode_kelas = k.kode_kelas
            JOIN kategori kat ON tk.id_kategori = kat.id
            LEFT JOIN jenis_transaksi jt ON tk.id_jenis_transaksi = jt.id
            JOIN bendahara b ON tk.id_bendahara = b.id
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement("DROP VIEW IF EXISTS v_transaksi_kas_lengkap");
        DB::statement("DROP VIEW IF EXISTS v_rekap_pembayaran_siswa");
        DB::statement("DROP VIEW IF EXISTS v_rekap_kas_kelas");
    }
};
