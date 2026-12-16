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

## Pengujian Otomatis

Jalankan seluruh unit dan feature test menggunakan perintah berikut:

```bash
php artisan test
```

---

## Lisensi

Proyek ini dirilis dengan lisensi open-source [MIT License](LICENSE).
