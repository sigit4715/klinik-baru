# Laporan Pekerjaan Sistem Klinik

Tanggal: 31 Oktober 2026
Repository: https://github.com/sigit4715/klinik-baru (branch `main`, commit terakhir `d354601`)

Catatan: laporan ini sengaja tidak memuat password, token, alamat server database, atau email user, karena repository saat ini public.

---

## 1. Ringkasan

| Bagian | Status |
|---|---|
| Upload ke repository baru `klinik-baru` | Selesai |
| Upgrade Laravel 11 → 12 dan patch keamanan dependensi | Selesai |
| Perbaikan login Google | Selesai (login sudah bisa) |
| Pembersihan data lama di database | Selesai |
| Audit sistem (bug, keamanan, fitur) | Selesai |
| Perbaikan bug data dan keuangan | Selesai |
| Manajemen role dan hak akses menu (fleksibel) | Selesai |
| Paket keamanan 1 | Selesai |
| Migrasi database hosting | Selesai |
| Uji di browser setelah migrasi | **Belum** (perlu dicek oleh Anda) |
| Pengaturan `.env` produksi dan ganti password/secret | **Belum** |
| Fitur tambahan (soft delete, kartu stok, audit log, dll.) | **Belum** |

---

## 2. Yang sudah dikerjakan

### 2.1 Git dan repository
- Mengecek identitas Git dan remote. Repository lama tidak diubah.
- Mengunggah project ke repository baru `sigit4715/klinik-baru`.
- GitHub menolak upload karena ada **Mapbox access token** di riwayat commit (`public/assets/js/script.min.js`). Token dihapus dari seluruh riwayat dan diganti teks `MAPBOX_TOKEN_REDACTED`.
- Branch `main` lokal sekarang mengikuti `klinik-baru/main`, jadi `git push` masuk ke repository baru.
- File `.env` tidak ikut ter-upload.

### 2.2 Upgrade dan keamanan dependensi
- Laravel **11.47.0 → 12.70.2**. Laravel 11 sudah tidak mendapat patch, termasuk untuk celah TokenGuard CVE-2026-114509.
- `composer audit`: **55 advisory di 17 paket → 0 advisory**.
- Sudah dicek berjalan di PHP 8.2 (Laragon) dan PHP 8.3 (hosting).

### 2.3 Login Google
- Panduan pembuatan OAuth Client (origin dan redirect URI untuk domain klinik).
- Error asli login Google kini dicatat ke `storage/logs/laravel.log` (`report($e)`) tanpa ditampilkan ke pengunjung.
- Penyebab gagal login ditemukan: password database di `.env` diawali `#`, sehingga terbaca kosong tanpa tanda kutip. Solusinya menulis `DB_PASSWORD="..."` dengan tanda kutip.

### 2.4 Pembersihan data
- Backup penuh dibuat sebelum penghapusan.
- Disimpan hanya transaksi tanggal **13 Mei 2026**: 24 antrian, 24 pasien terkait, 2 rekam medis, 2 pembayaran.
- Dihapus: 2.296 antrian, 1.471 pasien, 1.919 rekam medis, 1.848 pembayaran.
- Data master (dokter, obat, layanan, pengaturan klinik, user) tidak diubah.

### 2.5 Perbaikan bug (commit `540e6aa`)
| Bug | Perbaikan |
|---|---|
| Tanda vital tidak tersimpan | Tensi, suhu, nadi, napas, tinggi, dan berat kini disimpan dan divalidasi |
| Total pembayaran dari browser | Dihitung ulang di server dari harga master obat/layanan |
| Diskon dan uang kurang | Diskon ≤ subtotal; uang tunai harus ≥ total |
| Bayar dua kali | Dicegah dengan penguncian data; satu antrian satu pembayaran aktif |
| Stok obat bisa minus | Dicek dalam transaksi; qty negatif, obat kedaluwarsa, dan obat nonaktif ditolak |
| Rekam medis ganda | Dicegah di aplikasi dan di database (index unik) |
| Hapus pasien/dokter menghapus riwayat | Diblokir bila sudah ada kunjungan; relasi database diubah ke RESTRICT |
| Pembayaran lunas bisa dihapus | Harus dibatalkan dulu |
| Status bisa diubah sembarangan | Perpindahan status antrian dan pembayaran divalidasi |
| Pendapatan hari ini tidak masuk total minggu/bulan | Diperbaiki di dashboard dan laporan pembayaran |
| Nomor antrian/invoice/No. RM bisa bentrok | Index unik dan pembuatan ulang nomor otomatis bila bentrok |
| Simpan pasien error saat HP kosong | Kolom kontak dibuat opsional |
| Panggil antrian tidak per dokter | Pilihan dokter di halaman Antrian Hari Ini |
| Data antrian untuk layar TV terlalu lengkap | Hanya nomor, nama pasien, dan nama dokter |

### 2.6 Manajemen role dan hak akses (commit `d354601`)
- Menu baru **Pengaturan → Manajemen Role**.
- Setiap role punya daftar centang per menu dan aksi (lihat, tambah/edit, hapus, panggil antrian, proses bayar, laporan, dll.). Daftar hak akses ada di `config/permissions.php`.
- Role bisa **digabung**, misalnya Kasir + Apoteker:
  - centang beberapa role di daftar lalu klik **Gabung**, atau
  - klik tombol **+ Nama Role** di form role untuk menyalin hak aksesnya.
- Role bawaan: Administrator (selalu akses penuh), Dokter, Kasir, Apoteker, Staff Pendaftaran.
- Sidebar, menu atas, notifikasi, tombol aksi, dan ringkasan pendapatan di dashboard mengikuti hak akses.
- Halaman tanpa izin menampilkan halaman "Akses ditolak" (403).
- Pencegahan:
  - user non-admin tidak bisa memberi hak akses yang tidak dimilikinya,
  - Administrator aktif terakhir tidak bisa diturunkan, dinonaktifkan, atau dihapus,
  - user tidak bisa menonaktifkan akunnya sendiri.

### 2.7 Paket keamanan 1 (commit `d354601`)
- User yang dinonaktifkan langsung ter-logout.
- Login dibatasi 5 kali gagal per email dan IP; pesan login tidak membocorkan email mana yang terdaftar.
- Sesi diperbarui saat login dan dihapus saat logout.
- Kolom `role` dan `is_active` tidak bisa diisi lewat form secara massal.
- `/clear-cache` wajib login dengan hak akses "Bersihkan cache"; kunci lama tidak berlaku.
- Upload foto dokter hanya gambar (jpg, jpeg, png, webp, maks. 2 MB); file script di folder `storage` diblokir lewat `.htaccess`.
- Celah XSS lewat nama pasien/user di tombol konfirmasi dan layar display antrian ditutup.
- Nama file backup dibatasi; pesan error tidak lagi menampilkan detail sistem.
- Jumlah data per halaman dibatasi 5–100.
- Halaman demo template (chat, ecommerce, customer, dll.) ditutup.

### 2.8 Migrasi database hosting
- Backup baru dibuat sebelum migrasi.
- Migrasi `harden_clinic_data_integrity` dan `create_roles_table` berstatus **Ran**.
- Data tetap utuh. Tiga akun admin mendapat akses penuh; satu akun staff menjadi Staff Pendaftaran.
- Halaman login merespons normal (HTTP 200).

### 2.9 Pengujian yang dilakukan
- Tes otomatis sementara: 20 tes, 258 pengecekan, lulus di MySQL 8 dan SQLite.
- Migrasi diuji pada salinan backup produksi. Data lama ternyata berisi nomor antrian ganda; migrasi sudah menangani kasus ini.
- Semua halaman menu dibuka per role pada salinan data produksi: menu yang terlihat terbuka (200), menu yang tidak diizinkan ditolak (403).
- File tes sementara sudah dihapus dan tidak di-commit.

### 2.10 Lokasi backup (di komputer lokal, bukan di repository)
| File | Isi |
|---|---|
| `Documents\klinik-backup\u336094691_klinik-20261031-091157.sql` | Data lengkap sebelum pembersihan |
| `Documents\klinik-backup\u336094691_klinik-before-migrate-20261031-101016.sql` | Data setelah pembersihan, sebelum migrasi |

File backup berisi data pasien. Simpan di tempat aman dan jangan diunggah ke GitHub.

---

## 3. Yang belum dikerjakan / perlu tindakan

### 3.1 Penting, segera
| No | Tugas | Keterangan |
|---|---|---|
| 1 | Uji di browser setelah migrasi | Login admin, buka Manajemen Role, coba buat role gabungan, login Google, dan alur antrian → periksa → bayar |
| 2 | Bersihkan cache di hosting | `php artisan optimize:clear` atau buka `/clear-cache` sebagai admin |
| 3 | Matikan mode debug | Screenshot error terakhir menunjukkan halaman debug masih tampil. Set `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true` |
| 4 | Ganti password database | Sudah beberapa kali tertulis di chat. Perbarui `DB_PASSWORD="..."` di `.env` hosting dan lokal |
| 5 | Ganti Google Client Secret | Secret lama sudah tertulis di chat |
| 6 | Cabut token Mapbox lama dan buat token baru | Peta Mapbox tidak berfungsi sampai token baru dipasang |
| 7 | Batasi Remote MySQL | Database hosting bisa diakses dari internet; batasi ke IP yang perlu saja |
| 8 | Jadikan repository private | Saat ini public |

### 3.2 Perlu keputusan
| No | Tugas | Keterangan |
|---|---|---|
| 9 | `APP_KEY` sudah tertulis di chat | Mengganti `APP_KEY` akan mengeluarkan semua sesi login dan bisa membuat data terenkripsi lama tidak terbaca. Perlu direncanakan |
| 10 | `.env` lokal mengarah ke database hosting | Pengembangan lokal sebaiknya memakai database Laragon agar data asli tidak ikut berubah |
| 11 | Repository lama masih menyimpan token Mapbox | `facodeg/klinik1` dan `sigit4715/Klinik` tidak diubah |
| 12 | Pendaftaran akun terbuka | Akun baru tetap nonaktif sampai disetujui admin. Bisa ditutup atau dibatasi domain email |
| 13 | Branch lama di GitHub | `upgrade/laravel-12` dan `fix/bugs-and-rbac` sudah masuk `main` dan bisa dihapus |

### 3.3 Perbaikan kecil yang belum dikerjakan
- Fitur **lupa password** belum berfungsi (halaman ada, proses kirim email reset belum ada).
- Google Maps API key bawaan template masih tertulis di `resources/views/layout/app.blade.php` (baris 60).
- Menu atas template masih berisi link halaman demo (sekarang hanya menampilkan 403).
- File `.DS_Store` (2 file) masih ikut di repository.
- Belum ada `.env.example`.
- Belum ada tes otomatis yang disimpan di repository.
- Beberapa halaman bisa melambat saat data besar (laporan pasien memuat semua data, detail resep dimuat satu per satu).
- Rekam medis belum bisa diedit dan belum ada riwayat perubahan.

### 3.4 Fitur yang disarankan (belum dikerjakan)
1. Soft delete / arsip sebagai pengganti hapus permanen.
2. Kartu stok obat (masuk, keluar, retur) dan pengembalian stok saat pembatalan.
3. Audit log: siapa membuat, mengubah, atau menghapus rekam medis dan pembayaran.
4. Pembatalan dan refund pembayaran dengan alasan.
5. Menghubungkan akun dokter dengan data dokter, agar dokter hanya melihat antriannya sendiri.
6. Field BPJS / SATUSEHAT dan kode ICD-10 untuk diagnosis.
7. Antrian per dokter/poli di layar display TV.

---

## 4. Daftar commit

| Commit | Isi |
|---|---|
| `0910126` | Riwayat lama yang sudah dibersihkan dari token Mapbox |
| `f0e17a0` | Upgrade ke Laravel 12 dan patch dependensi |
| `8bad6a4` | Pencatatan error login Google |
| `540e6aa` | Perbaikan bug data dan keuangan |
| `d354601` | Manajemen role, hak akses menu, dan paket keamanan 1 |

## 5. Langkah update hosting berikutnya (bila ada perubahan baru)
```bash
git pull
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan optimize:clear
```
Selalu backup database lewat phpMyAdmin sebelum menjalankan `migrate`.
