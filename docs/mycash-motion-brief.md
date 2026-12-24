# MyCash — Motion Graphic Brief (Konteks Produk)

> **Dokumen ini bukan skenario jadi.** Ini brief konteks + guardrail untuk diberikan ke agent AI pembuat motion graphic. Agent tersebut yang menyusun skenario, storyboard, dan/atau film-nya.
>
> **Cara pakai:** tempel seluruh isi file ini ke agent AI lain (mis. agent dengan skill `cinetic-studio`), lalu minta salah satu deliverable yang tertera di bagian *Deliverable yang diminta*. Semua fakta produk di sini sudah diverifikasi dari kode sumber aplikasi; klaim yang **belum** terverifikasi ditandai eksplisit agar tidak dipakai sembarangan.

---

## TL;DR for the producing agent (EN)

MyCash is a **web app for managing school class funds** (Laravel 13 + Tailwind, Indonesian UI, 4 roles: Super Admin, Wali Kelas / homeroom teacher, Bendahara / class treasurer, Siswa / student). Verified core value: **tap-a-name checklist that auto-allocates fee payments into monthly/weekly periods and instantly flips a student between Lunas / Dicicil / Menunggak**, plus an **audit trail that records who edited or deleted a transaction, when, and why**, and **one-click official Excel/PDF reports**. Everything is class-scoped (each treasurer only sees their own class) and balances can never go negative.

Make a **22–32 s launch film**, 1920×1080 @ 60 fps with music and sound design, plus a **1080×1920 portrait cut** for Reels/TikTok. Mute-legible. Show something only this product can show within the first 2 s (a payment tap that fills a period and flips a status). One visual rule, developed in different ways; one connected proof; clean stationary ending. Never show real student data, NIS, emails, or credentials — use the demo roster in this document. Do not claim an Android app, encryption, or backups unless the client confirms.

Brand: navy `#1B4F72`, teal `#5DCAA5`, sky `#38BDF8`, dark `#060D17`, light `#F8FAFC`. Wordmark is lowercase **mycash** with an accent dot. Tagline: **"Akurat. Cepat. Transparan."**

---

## 1. Produk & posisioning (terverifikasi)

| Item | Detail |
|---|---|
| Nama | MyCash |
| Kategori | Aplikasi web pembukuan kas kelas & iuran sekolah |
| Tagline resmi | **Akurat. Cepat. Transparan.** (biru aksen titik di belakang tiap kata) |
| Deskripsi singkat | Mengelola pencatatan, pemantauan, dan pelaporan kas kelas secara transparan, terstruktur, dan akuntabel |
| Pengguna | Bendahara kelas, wali kelas, siswa, dan super admin sekolah |
| Platform | Web responsif (mobile-first; dipakai dari HP saat keliling kelas) + REST API untuk klien mobile |
| Teknologi | Laravel 13, PHP 8.3+, MySQL/MariaDB, Tailwind CSS, Alpine.js, Vite |

**Masalah yang diperangi:** buku kas tulis yang sobek/terkena air, nota hilang, salah hitung, dan **prasangka "uangnya selisih"** antar siswa. Kalimat kunci dari situs: *"Tidak ada lagi buku kas basah, nota hilang, atau selisih uang."*

**Janji inti:** tidak ada lagi kas yang selisih atau dicurigai — integritas bendahara terjaga, pengawasan wali kelas mudah, siswa mendapat kepastian.

## 2. Audiens & pesan inti

| Audiens | Yang mereka butuhkan dari film ini |
|---|---|
| Bendahara kelas (siswa) | "Saya bisa catat setoran cepat dari HP, tanpa kalkulator dan tanpa takut salah hitung." |
| Wali kelas | "Saya bisa lihat laporan kelas kapan pun dan menunjuk/pantau bendahara tanpa ribet." |
| Siswa umum | "Saya bisa cek sendiri status pembayaran saya — transparan, tidak perlu bertanya." |
| Kepala sekolah / super admin | "Ada jejak audit dan laporan resmi, jadi kas kelas bisa diaudit." |

Pesan tunggal yang harus bisa dijelaskan penonton ke temannya setelah menonton: **"catat iuran kelas dalam hitungan detik, semua perubahan terekam, laporan resmi sekali klik."**

## 3. Fakta terverifikasi vs klaim yang perlu konfirmasi klien

**Boleh dipakai (terverifikasi di kode):**
- Checklist iuran otomatis: setoran atas kategori **"Uang Kas"** dialokasikan otomatis ke periode iuran yang belum lunas; status siswa berubah menjadi **Lunas / Dicicil / Menunggak** dan persentase kepatuhan terhitung.
- Periode iuran fleksibel: **bulanan** atau **mingguan**, nominal standar per kelas dapat diatur (contoh seeder: Rp 20.000/bulan).
- **Audit trail** (`log_transaksi_kas`): setiap transaksi yang dibuat, diedit, atau dihapus menyimpan aksi, alasan wajib, data sebelum/sesudah, user, dan waktu.
- **Ekspor laporan**: Excel (.xlsx) dan PDF (kop kelas, ringkasan saldo awal/akhir, kolom tanda tangan bendahara & wali kelas).
- **Validasi saldo**: pengeluaran tidak boleh melebihi saldo; saldo kas tidak boleh minus (validasi berlaku saat mencatat, mengubah, dan menghapus).
- **Role-based access** 4 peran, terpisah penuh: bendahara hanya mengelola kelasnya, wali kelas memantau kelas yang diampu, siswa melihat status pribadi & matriks kelas.
- **Kategori transaksi per kelas** (kustom atau bawaan sistem).
- **Pengumuman kelas + notifikasi** ke siswa (termasuk notifikasi otomatis saat pembayaran kas dicatat).
- **Login** via email, **NIS** siswa/bendahara, atau **NIP** wali kelas.
- Data master: kelas (kode + nama), siswa, bendahara (ditunjuk oleh wali kelas), wali kelas.

**JANGAN dipakai tanpa konfirmasi klien (klaim pemasaran di situs, belum ada buktinya di repo):**
- "Tersedia aplikasi Android" — repo hanya punya REST API (`/api/mobile/*`); tidak ada kode aplikasi Android.
- "Database terenkripsi", "backup berkala", "cloud database" — bergantung infrastruktur hosting, bukan fitur yang bisa ditunjukkan.
- Superlatif ("terbaik", "nomor 1"), angka metrik pengguna, atau klaim rilis.

## 4. Brand kit

### Warna
| Peran | Hex | Pemakaian |
|---|---|---|
| Navy (primer) | `#1B4F72` | Header, sidebar, tombol utama, latar section "Kenapa MyCash" |
| Navy light | `#2471A3` | Hover/aksen sekunder |
| Navy dark | `#154360` | State aktif |
| Teal (aksen utama) | `#5DCAA5` | Status positif, highlight checklist, progress |
| Sky | `#38BDF8` | Titik aksen wordmark di latar gelap, teks label pada section navy |
| Dark void | `#060D17` | Latar gelap hero/film |
| Light | `#F8FAFC` | Latar terang section fitur |
| Cream (dashboard) | `#FDF2DE` | Latar halaman dashboard dengan grid tipis 10px navy `rgba(27,79,114,.07)` |
| Hijau status | `#059669` / bg `#ECFDF5` | "Lunas", pemasukan |
| Merah status | `#E11D48` / bg `#FFF1F2` | "Menunggak", pengeluaran |

### Tipografi & wordmark
- **Wordmark:** `mycash` huruf kecil, tebal, dengan titik aksen di belakang (biru sky di latar gelap, navy di latar terang). Ada logo gambar: `public/assets/logo-mycash.png`.
- Landing page: **Satoshi** (Fontshare), mono **JetBrains Mono** untuk label telemetri/kode.
- Aplikasi: **Work Sans** (body), **Manrope** (heading), **JetBrains Mono** (angka/font mono).
- Aturan: seluruhnya sans-serif. Satu tempat baca per komposisi, tanpa tumpukan huruf ekstra tebal.

### Tone of voice
Tenang, editorial, percaya diri, tanpa hype. Kalimat pendek. Menyebut konkret ("Rp 20.000", "Lunas", "alasan revisi") daripada abstrak. Bahasa Indonesia semi-formal yang mudah dipahami siswa SMA/SMK.

## 5. Aset yang benar-benar ada (bisa dipakai / jadi referensi)

| File | Isi | Spesifikasi |
|---|---|---|
| `public/assets/hero-loop.mp4` | Video hero landing (pembukuan/logo dalam gerak, diputar berulang) | 1920×1080, 30 fps, 6 detik, 297 KB |
| `public/assets/Hero.webp` | Still hero | 1920×1072, 209 KB |
| `public/assets/hero-poster.jpg` | Poster/frame pertama video | 1920×1080, 57 KB |
| `public/assets/logo-mycash.png` | Logo / mark MyCash | 1920×1920, latar transparan |
| `public/assets/favicon.png` | Ikon kecil | 32×32 |
| `resources/views/welcome.blade.php` | Sumber copy resmi landing (hero, fitur, keunggulan, FAQ) | — |
| `README.md` | Ringkasan fitur & peran resmi | — |

> Catatan produksi: aset di atas boleh dipakai sebagai bahan/awalan. Video hero 6 detik dapat dipotong sebagai insert nyata, tetapi periksa apakah potongannya cocok dan objek utama di dalamnya tetap terbaca.

### Data demo untuk merekonstruksi layar UI (aman dipakai, bukan data orang nyata)
- Kelas: **XII RPL 1** (kode `XII-RPL-1`), iuran **bulanan Rp 20.000**.
- Wali kelas: **Pak Ali**.
- Roster siswa demo: Budi Santoso, Siti Rahayu, Andi Prasetyo, Dewi Lestari, Rizki Firmansyah.
- Label & state yang harus muncul apa adanya: kategori **"Uang Kas"**, status **"Lunas" / "Dicicil" / "Menunggak"**, tipe **"Pemasukan" / "Pengeluaran"**, judul halaman **"Checklist Kas Siswa"**, **"Laporan Keuangan Kas"**, **"Audit Trail"**.
- Simulasi yang sah: setoran Rp 20.000 untuk "Budi Santoso" → sel periode bulan yang sebelumnya kosong berubah menjadi tercentang → status berubah dari **Menunggak** ke **Lunas** → entri audit trail muncul dengan aksi + waktu.

## 6. Deliverable yang diminta

Wajib, dalam urutan prioritas:

1. **Film utama (hero cut)** — 1920×1080, 60 progressive fps, H.264 Rec.709, dengan musik + sound design. Durasi sasaran **22–32 detik** (brief launch). Harus jelas tanpa suara (*mute-first*).
2. **Potongan portrait** — 1080×1920, untuk Reels/TikTok/Status. Boleh cut yang sama dikomposisi ulang, bukan sekadar di-crop.
3. **Sumber yang bisa dibangun ulang** — proyek yang dapat di-render ulang (mis. skrip Python/Skia, After Effects project, atau WebGL) + catatan perintah/render.
4. **Paket serah terima** — teks skenario dengan timecode (script), 3–6 still (contact sheet), daftar kredit & lisensi aset pihak ketiga, catatan apa yang nyata vs rekonstruksi.

Opsional: versi 30 detik untuk presentasi sekolah, dan versi 6 detik untuk pre-roll.

## 7. Arahan kreatif wajib

Ikuti aturan berikut; pilih teknik sesuka agent, tapi jangan langgar:

- **Bukti di 2 detik pertama.** Tunjukkan sesuatu yang hanya produk ini bisa: jari mengetuk satu nama → sel periode terisi → status berubah warna. Bukan logo berputar atau sekadar teks masuk.
- **Titik pandang penonton dulu**, baru teknik. Satu kalimat dalam bahasa penonton Indonesia; potong di tempat gambar bisa menyelesaikan pikiran.
- **Satu tempat baca.** Satu baris pendek (1–5 kata) berukuran ±5–8% tinggi frame; jangan tumpuk teks dan jangan ulang label yang sudah terlihat di UI.
- **Satu aturan visual** yang dikembangkan dalam beberapa cara (mis. warna status yang sama muncul di checklist, di ringkasan, lalu di laporan). Sertakan satu transformasi dengan frame antara yang benar-benar menarik, plus aksen kecil terkait.
- **Satu contoh yang tersambung** membuktikan klaim utama (setoran → periode → status → audit trail → laporan), bukan kumpulan fitur terpisah.
- **Tiap bagian punya ritme internal.** Jangan biarkan komposisi yang sama diam >3 detik tanpa perubahan konsekuensi. Setelah rush, beri payoff pendek yang bersih.
- **Kedalaman** lewat oklusi yang tepat, kecepatan berbeda, dan detail nyata di beberapa skala. Uji dengan kamera diam dan pointer/headline disembunyikan.
- **Skor lebih dulu sebelum mengunci gambar.** Pilih track berlisensi yang boleh dipakai; beri aksen tepat pada perubahan status, sisipkan ruang hening sesaat sebelum langkah penting.
- **Tutup dengan bersih dan diam** (1–1,5 detik), tanpa drift atau kilauan sisa. Wordmark `mycash.` duduk tenang di tengah optis.
- Hindari: efek yang bisa dipakai produk lain (swap nama bebas), zoom beruntun, header diam di atas demo berulang, props/scenery/simulasi perangkat yang tak diminta, teks berklise ("revolusioner", "game changer").

**Hindari juga:** menampilkan data siswa nyata/NIS/email/kata sandi, atau mengarang fitur yang tidak ada (lihat bagian 3).

## 8. Kerangka beat yang disarankan (bukan skenario final)

Kerangka awal untuk agent gunakan atau ganti:

1. **0–2,5 s — Masalah.** Buku tulis/nota berserak di atas meja kelas, satu baris teks: *"selisih Rp —"*. Buku itu tersapu/luntur menjadi antarmuka gelap `#060D17`.
2. **2,5–9 s — Bukti inti.** Jari mengetuk satu nama → sel bulan terisi → status Menunggak → Lunas (teal). Angka saldo bergerak. Satu baris: *"Catat setoran dalam hitungan detik."*
3. **9–16 s — Jejak.** Panel audit trail terbuka: aksi `edit`, **alasan** yang wajib diisi, waktu, pelaku. Satu baris: *"Setiap perubahan terekam. Tidak bisa disembunyikan."*
4. **16–24 s — Bukti kedua.** Sekali klik → lembar laporan PDF/Excel meluncur keluar, kop kelas + kolom tanda tangan. Satu baris: *"Laporan resmi sekali klik."*
5. **24–30 s — Konteks peran.** Empat peran bergantian di satu layar tenang (Bendahara → Wali Kelas → Siswa → Admin) — bukan empat demo, tapi satu sistem yang sama dilihat berbeda.
6. **30–32 s — Penutup.** Layar bersih, wordmark `mycash.`, tagline **"Akurat. Cepat. Transparan."**

Alternatif pembuka yang patut dicoba: buka langsung pada **hasil** (lembar laporan bertanda tangan) lalu potong balik ke aksi yang menghasilkannya; atau buka pada **detail input** (jari + sel) yang membesar menjadi seluruh komposisi.

## 9. Guardrail data & etika

- Dilarang menampilkan nama asli orang nyata, NIS asli, email, nomor HP, kata sandi, atau token. Pakai roster demo pada bagian 5.
- Bedakan jelas mana **rekaman nyata** (mis. potongan `hero-loop.mp4`) dan mana **rekonstruksi UI**; catat di paket serah terima.
- Jangan bikin fitur/angka/laporan yang tidak ada di aplikasi.
- Aset pihak ketiga (musik, font, footage) wajib berlisensi untuk distribusi komersial; catat artist, lisensi, URL, dan aturan atribusi.
- Simpan file sumber pihak ketiga terpisah dari paket redistribusi.

## 10. Checklist penerimaan (untuk agent sekaligus untuk review klien)

- [ ] Durasi & format sesuai (1920×1080 60p, plus 1080×1920), jumlah frame decoded cocok dengan durasi.
- [ ] Jelas tanpa suara pada lebar ponsel; klaim utama terbaca di tengah film.
- [ ] 2 detik pertama menampilkan perubahan spesifik produk ini.
- [ ] Satu tempat baca; hierarki teks konsisten; baseline stabil saat gerak.
- [ ] Satu aturan visual dikembangkan berulang; ada satu transformasi kuat; satu contoh bukti tersambung.
- [ ] Transit tajam 6–18 frame menyambung perubahan komposisi; tidak ada komposisi diam >3 detik tanpa konsekuensi.
- [ ] Audio: mulai sekitar −15 s/d −14 LUFS integrated, di bawah −1 dBTP setelah encoding; tidak ada serangan suara telat; cek stereo, mono, dan volume rendah.
- [ ] Ujung bersih & stasioner 1–1,5 detik; tidak ada drift, caret nyasar, atau ekor terpotong.
- [ ] Verifikasi visual wordmark pada batas optis tengah, di layar penuh dan lebar ponsel.
- [ ] Paket serah terima lengkap: film, sumber dapat dibangun ulang, skrip ber-timecode, contact sheet, kredit & lisensi, catatan rekonstruksi.

## 11. Di mana agent bisa memverifikasi sendiri (repo aplikasi)

| Butuh | Buka |
|---|---|
| Copy resmi landing (hero, fitur, keunggulan, FAQ, CTA) | `resources/views/welcome.blade.php` |
| Daftar fitur & peran | `README.md` |
| Status & label UI persis | `resources/views/components/checklist-mobile-table.blade.php`, `resources/views/bendahara/reports/index.blade.php` |
| Aturan bisnis (alokasi iuran, validasi saldo, audit log) | `app/Services/KasTransactionService.php`, `app/Models/LogTransaksiKas.php` |
| Data demo | `database/seeders/DatabaseSeeder.php` |
| Aset hero nyata | `public/assets/` |

---

*Versi dokumen: 1.0 — dibuat dari kode sumber MyCash (branch `main`) pada 25 Des 2026. Perbarui bila ada fitur/klaim baru sebelum dipakai lagi.*
