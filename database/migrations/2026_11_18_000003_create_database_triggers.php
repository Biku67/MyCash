<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Creates database triggers to enforce business integrity rules directly in MySQL.
     */
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        // 1. Trigger: Cegah Saldo Kas Negatif saat INSERT Pengeluaran
        DB::unprepared("DROP TRIGGER IF EXISTS trg_prevent_negative_kas_insert");
        DB::unprepared("
            CREATE TRIGGER trg_prevent_negative_kas_insert
            BEFORE INSERT ON transaksi_kas
            FOR EACH ROW
            BEGIN
                DECLARE v_saldo DECIMAL(15,2);

                IF NEW.jenis_transaksi = 'pengeluaran' THEN
                    SET v_saldo = fn_hitung_saldo_kelas(NEW.kode_kelas);
                    IF NEW.total_nominal > v_saldo THEN
                        SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'Trigger Error: Saldo kas tidak mencukupi untuk melakukan transaksi pengeluaran ini.';
                    END IF;
                END IF;
            END
        ");

        // 2. Trigger: Cegah Saldo Kas Negatif saat UPDATE Transaksi
        DB::unprepared("DROP TRIGGER IF EXISTS trg_prevent_negative_kas_update");
        DB::unprepared("
            CREATE TRIGGER trg_prevent_negative_kas_update
            BEFORE UPDATE ON transaksi_kas
            FOR EACH ROW
            BEGIN
                DECLARE v_saldo DECIMAL(15,2);
                DECLARE v_diff DECIMAL(15,2);

                IF NEW.jenis_transaksi = 'pengeluaran' THEN
                    SET v_saldo = fn_hitung_saldo_kelas(NEW.kode_kelas);
                    IF OLD.jenis_transaksi = 'pengeluaran' THEN
                        SET v_diff = NEW.total_nominal - OLD.total_nominal;
                        IF v_diff > v_saldo THEN
                            SIGNAL SQLSTATE '45000'
                            SET MESSAGE_TEXT = 'Trigger Error: Perubahan nominal melebihi sisa saldo kas yang tersedia.';
                        END IF;
                    ELSE
                        IF (NEW.total_nominal + OLD.total_nominal) > v_saldo THEN
                            SIGNAL SQLSTATE '45000'
                            SET MESSAGE_TEXT = 'Trigger Error: Saldo kas tidak mencukupi jika pemasukan diubah menjadi pengeluaran.';
                        END IF;
                    END IF;
                END IF;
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

        DB::unprepared("DROP TRIGGER IF EXISTS trg_prevent_negative_kas_update");
        DB::unprepared("DROP TRIGGER IF EXISTS trg_prevent_negative_kas_insert");
    }
};
