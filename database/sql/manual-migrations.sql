-- Migrasi manual untuk hosting tanpa terminal / SSH.
-- Jalankan seluruh isi file ini SEKALI lewat phpMyAdmin (tab SQL) pada database MyCash.
-- Hasilnya identik dengan `php artisan migrate`, dan tetap mencatat baris di tabel
-- `migrations` supaya `php artisan migrate` tidak menjalankannya dua kali.
--
-- Perhatian: lewati blok yang indeks/kolomnya sudah ada (phpMyAdmin akan error
-- "Duplicate column name" / "Duplicate key name" — aman untuk diabaikan).

-- 1) 2026_12_21_000001_add_performance_indexes
ALTER TABLE `transaksi_kas`
    ADD INDEX `transaksi_kas_kelas_tanggal_index` (`kode_kelas`, `tanggal_transaksi`);

ALTER TABLE `detail_transaksi_kas`
    ADD INDEX `detail_kas_siswa_periode_index` (`id_siswa`, `periode`, `created_at`);

ALTER TABLE `log_transaksi_kas`
    ADD INDEX `log_kas_kelas_belum_dibaca_index` (`kode_kelas`, `is_read`, `created_at`);

-- 2) 2026_12_24_000001_add_mobile_api_token_to_users_table
ALTER TABLE `users`
    ADD COLUMN `mobile_api_token_hash` VARCHAR(64) NULL AFTER `remember_token`,
    ADD UNIQUE `users_mobile_api_token_hash_unique` (`mobile_api_token_hash`);

-- 3) Tandai migrasi di atas sebagai sudah dijalankan
SET @next_batch := (SELECT COALESCE(MAX(`batch`), 0) + 1 FROM (SELECT `batch` FROM `migrations`) AS `m`);

INSERT INTO `migrations` (`migration`, `batch`) VALUES
    ('2026_12_21_000001_add_performance_indexes', @next_batch),
    ('2026_12_24_000001_add_mobile_api_token_to_users_table', @next_batch);
