# MyCash - Sistem Manajemen Kas Kelas

MyCash adalah aplikasi web berbasis Laravel 13 dan Tailwind CSS yang dirancang untuk mengelola pencatatan, pemantauan, dan pelaporan keuangan kas kelas di lingkungan sekolah secara transparan, terstruktur, dan akuntabel.

---

## Fitur Utama

### Hak Akses Pengguna (Multi-Role)
- **Super Admin**: Mengelola data master kelas, akun wali kelas, dan akun bendahara secara terpusat.
- **Wali Kelas**: Mengelola daftar siswa pada kelas yang diampu, menunjuk atau mencabut hak akses bendahara dari daftar siswa, mereset kata sandi siswa, serta memantau checklist iuran dan laporan keuangan kelas.
- **Bendahara**: Mencatat transaksi pemasukan dan pengeluaran kas (dengan validasi saldo agar tidak negatif), mengelola kategori transaksi per kelas, memantau matriks checklist iuran siswa (periode bulanan atau mingguan), menerbitkan pengumuman kelas, serta mengekspor laporan dalam format Excel dan PDF.
- **Siswa**: Memantau status pembayaran iuran kas pribadi, melihat matriks checklist periode, menerima notifikasi transaksi, dan membaca pengumuman kelas.

### Kemampuan Teknis Utama
- **Checklist Iuran Otomatis**: Setoran kas masuk yang dicatat bendahara secara otomatis memperbarui status pembayaran periode siswa (Lunas, Dicicil, atau Menunggak), baik pada tabel DataTables di desktop maupun kartu ringkas di perangkat mobile.
- **Ekspor Laporan Dua Versi**: Mendukung ekspor Excel dan PDF untuk laporan keseluruhan transaksi maupun laporan matriks kas setiap siswa.
- **Integritas Data**: Dilengkapi database transaction, custom exception handling, audit log transaksi, serta objek basis data MySQL (Views, Stored Functions, Stored Procedures, dan Triggers).

---

## Teknologi yang Digunakan

- **Backend**: PHP 8.3+, Laravel 13, Spatie Laravel Permission, Yajra DataTables
- **Frontend**: Laravel Blade, Tailwind CSS, Alpine.js, Vite
- **Basis Data**: MySQL / MariaDB (serta SQLite untuk pengujian)
- **Ekspor Dokumen**: Maatwebsite Excel, Barryvdh Laravel DomPDF

---

## Panduan Instalasi

### Prasyarat
- PHP >= 8.3 (dengan ekstensi `pdo_mysql`, `mbstring`, `openssl`, `gd`, `zip`)
- Composer >= 2.0
- Node.js & NPM
- MySQL / MariaDB >= 8.0

### Langkah Instalasi
1. Clone repositori dan masuk ke direktori proyek:
   ```bash
   git clone https://github.com/Biku67/MyCash.git
   cd MyCash
   ```

2. Install dependensi PHP dan JavaScript:
   ```bash
   composer install
   npm install
   ```

3. Salin file konfigurasi `.env.example` menjadi `.env`, sesuaikan koneksi basis data, lalu buat application key:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

4. Jalankan migrasi dan seeder basis data:
   ```bash
   php artisan migrate --seed
   ```

5. Kompilasi aset frontend:
   ```bash
   npm run build
   ```

6. Jalankan server pengembangan lokal:
   ```bash
   php artisan serve
   ```
   Akses aplikasi melalui `http://127.0.0.1:8000`.

---

## Akun Default (Seeder)

Seluruh akun hasil seeder menggunakan kata sandi default: `password`

| Peran | Email | Keterangan |
| :--- | :--- | :--- |
| Super Admin | `admin@mycash.app` | Akses penuh data master sekolah |
| Wali Kelas | `walikelas@mycash.app` | Mengampu kelas XII RPL 1 |
| Siswa | `budi@siswa.app` | Akun siswa kelas XII RPL 1 (termasuk `siti@siswa.app`, `andi@siswa.app`, `dewi@siswa.app`, `rizki@siswa.app`) |
| Bendahara | Ditunjuk oleh Wali Kelas | Dapat ditunjuk langsung dari daftar siswa kelas XII RPL 1 |

---

## Deploy ke Shared Hosting (`public_html` terpisah)

Pada hosting yang document root-nya `public_html` terletak di luar direktori aplikasi Laravel, aset statis perlu berada di `public_html`. Ada tiga cara, pilih sesuai akses yang tersedia.

### Opsi A — Tanpa terminal, tanpa unggah file (paling mudah)

Tidak perlu melakukan apa pun. `routes/web.php` sudah punya fallback yang menyajikan `assets/*`, `build/assets/*`, `vendor/*`, `favicon.ico`, dan `robots.txt` langsung dari `base_path('public')`. Aset pasti termuat; konsekuensinya setiap file aset dilayani lewat PHP (sedikit lebih lambat).

### Opsi B — Tanpa terminal, unggah manual lewat cPanel File Manager (lebih cepat)

Di komputer (Laragon):

```bash
npm run build
powershell -ExecutionPolicy Bypass -File scripts/make-asset-archive.ps1
```

Lalu di cPanel: **File Manager → `public_html` → Upload `storage/app/mycash-assets.zip` → klik kanan → Extract**. Setelah itu aset dilayani Apache langsung dan bisa di-cache dengan header di `.htaccess`.

### Opsi C — Ada terminal/SSH

```bash
npm run build
php scripts/sync-public-assets.php /path/ke/public_html
php artisan config:cache && php artisan route:cache && php artisan view:cache
```

Catatan:
- Script/sinkronisasi hanya menyalin `public/build`, `public/assets`, dan `public/vendor`; `index.php` serta `.htaccess` milik hosting tidak ditimpa.
- Aset lama ber-hash di `public_html/build/assets` dibersihkan otomatis oleh script sinkronisasi.
- **Jalankan migrasi baru** (`2026_12_21_000001_add_performance_indexes` dan `2026_12_24_000001_add_mobile_api_token_to_users_table`). Tanpa terminal: import `database/sql/manual-migrations.sql` lewat phpMyAdmin, atau tambahkan satu Cron Job sekali jalan di cPanel yang menjalankan `/usr/local/bin/php /home/USER/NAMA_APP/artisan migrate --force`.
- Salin aturan kompresi (`mod_deflate`) dan cache (`mod_expires` / `Cache-Control: immutable`) dari `public/.htaccess` ke `.htaccess` di `public_html`, karena `.htaccess` di dalam repo tidak aktif pada model hosting ini.

## Autentikasi API Mobile

Endpoint `/api/mobile/dashboard` dan `/api/mobile/history` **wajib** menyertakan token yang didapat dari `POST /api/mobile/login`:

```
Authorization: Bearer <token>
```

(Parameter `api_token` juga diterima.) Token disimpan sebagai hash SHA-256 di kolom `users.mobile_api_token_hash`; login baru mengganti token lama. Token hanya boleh mengakses `user_id` dan `kode_kelas` milik akun itu sendiri — permintaan ke kelas lain ditolak 403.

> Konsekuensi: aplikasi mobile perlu menyimpan token hasil login dan mengirimkannya pada setiap request laporan. Jalankan `php artisan migrate` setelah update ini (migrasi `2026_12_24_000001_add_mobile_api_token_to_users_table`).

## Catatan Keamanan Produksi

- Set `APP_DEBUG=false` dan `APP_ENV=production`. Cookie sesi otomatis diberi flag `Secure` saat `APP_ENV=production` (lihat `config/session.php`); untuk hosting HTTPS di belakang proxy, `AppServiceProvider` memaksa skema HTTPS.
- Middleware `App\Http\Middleware\SecurityHeaders` menambahkan `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`, CSP, serta HSTS pada request HTTPS. `public/.htaccess` juga menolak akses ke dotfile/file konfigurasi — salin aturan ini ke `.htaccess` di `public_html` bila document root terpisah.
- Pendaftaran akun publik sengaja dimatikan; akun dibuat oleh Super Admin atau Wali Kelas. Logout hanya lewat `POST` dengan CSRF token.
- Teks yang berasal dari user disanitasi sebelum ditulis ke Excel (`App\Support\ExportText`) untuk mencegah formula injection.

## Pengujian Otomatis

Jalankan seluruh unit dan feature test menggunakan perintah berikut:

```bash
php artisan test
```

---

## Lisensi

Proyek ini dirilis dengan lisensi open-source [MIT License](LICENSE).
