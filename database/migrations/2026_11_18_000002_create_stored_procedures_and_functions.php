<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Creates MySQL Stored Procedures and Stored Functions.
     */
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        // 1. Stored Function: Hitung Saldo Bersih Kas Kelas
        DB::unprepared("DROP FUNCTION IF EXISTS fn_hitung_saldo_kelas");
        DB::unprepared("
            CREATE FUNCTION fn_hitung_saldo_kelas(p_kode_kelas VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci)
            RETURNS DECIMAL(15,2)
            DETERMINISTIC
            READS SQL DATA
            BEGIN
                DECLARE v_masuk DECIMAL(15,2) DEFAULT 0;
                DECLARE v_keluar DECIMAL(15,2) DEFAULT 0;

                SELECT COALESCE(SUM(total_nominal), 0) INTO v_masuk
                FROM transaksi_kas
                WHERE kode_kelas = p_kode_kelas AND jenis_transaksi = 'pemasukan';

                SELECT COALESCE(SUM(total_nominal), 0) INTO v_keluar
                FROM transaksi_kas
                WHERE kode_kelas = p_kode_kelas AND jenis_transaksi = 'pengeluaran';

                RETURN (v_masuk - v_keluar);
            END
        ");

        // 2. Stored Function: Hitung Total Iuran yang Dibayar Siswa
        DB::unprepared("DROP FUNCTION IF EXISTS fn_total_iuran_siswa");
        DB::unprepared("
            CREATE FUNCTION fn_total_iuran_siswa(p_id_siswa INT)
            RETURNS DECIMAL(15,2)
            DETERMINISTIC
            READS SQL DATA
            BEGIN
                DECLARE v_total DECIMAL(15,2) DEFAULT 0;

                SELECT COALESCE(SUM(nominal), 0) INTO v_total
                FROM detail_transaksi_kas
                WHERE id_siswa = p_id_siswa;

                RETURN v_total;
            END
        ");

        // 3. Stored Procedure: Rekap Saldo Kas Kelas (Menggunakan Parameter IN dan OUT)
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_rekap_kas_kelas");
        DB::unprepared("
            CREATE PROCEDURE sp_rekap_kas_kelas(
                IN p_kode_kelas VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
                OUT p_total_masuk DECIMAL(15,2),
                OUT p_total_keluar DECIMAL(15,2),
                OUT p_saldo DECIMAL(15,2)
            )
            BEGIN
                SELECT 
                    COALESCE(SUM(CASE WHEN jenis_transaksi = 'pemasukan' THEN total_nominal ELSE 0 END), 0),
                    COALESCE(SUM(CASE WHEN jenis_transaksi = 'pengeluaran' THEN total_nominal ELSE 0 END), 0)
                INTO p_total_masuk, p_total_keluar
                FROM transaksi_kas
                WHERE kode_kelas = p_kode_kelas;

                SET p_saldo = p_total_masuk - p_total_keluar;
            END
        ");

        // 4. Stored Procedure: Ambil Transaksi Berdasarkan Kategori
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_get_transaksi_by_kategori");
        DB::unprepared("
            CREATE PROCEDURE sp_get_transaksi_by_kategori(
                IN p_kode_kelas VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
                IN p_id_kategori INT
            )
            BEGIN
                SELECT 
                    tk.id,
                    tk.tanggal_transaksi,
                    tk.total_nominal,
                    tk.jenis_transaksi,
                    tk.keterangan,
                    b.nama AS nama_bendahara
                FROM transaksi_kas tk
                JOIN bendahara b ON tk.id_bendahara = b.id
                WHERE tk.kode_kelas = p_kode_kelas 
                  AND tk.id_kategori = p_id_kategori
                ORDER BY tk.tanggal_transaksi DESC;
            END
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::unprepared("DROP PROCEDURE IF EXISTS sp_get_transaksi_by_kategori");
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_rekap_kas_kelas");
        DB::unprepared("DROP FUNCTION IF EXISTS fn_total_iuran_siswa");
        DB::unprepared("DROP FUNCTION IF EXISTS fn_hitung_saldo_kelas");
    }
};
