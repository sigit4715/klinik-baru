# Fitur Baru: Arsip Data, Kartu Stok Obat, Audit Log, Refund Pembayaran

Branch: `feature/archive-stock-audit-refund`

---

## 1. Arsip Data (soft delete)

**Menu:** Pengaturan → **Arsip Data** (hak akses: *Arsip data: lihat & pulihkan data yang dihapus*)

- Tombol **Hapus** pada pasien, dokter, obat, layanan, dan antrian kini memindahkan data ke Arsip, bukan menghapus permanen.
- Riwayat tetap utuh. Rekam medis, pembayaran, invoice, dan laporan masih menampilkan nama pasien, dokter, dan obat yang diarsipkan.
- Data di Arsip bisa dicari dan dikembalikan dengan tombol **Pulihkan**.
- Data yang diarsipkan tidak muncul di daftar, pilihan pendaftaran, atau resep baru.
- Aturan:
  - Pasien atau dokter yang masih punya antrian **menunggu / sedang diperiksa** tidak bisa diarsipkan.
  - Antrian yang sudah punya rekam medis atau pembayaran tetap tidak bisa dihapus.
  - NIK, nomor SIP, dan email tetap "terpakai" selama datanya di Arsip. Untuk data yang sama, pulihkan dari Arsip, jangan dibuat baru.
- Tidak ada hapus permanen dari aplikasi.

## 2. Kartu Stok Obat

**Menu:** Obat → Daftar Obat → tombol **Kartu Stok** (ikon papan) di tiap obat, atau dari halaman Stok Rendah.

- Setiap perubahan stok dicatat: tanggal, jenis, jumlah masuk/keluar, saldo setelahnya, keterangan, dan siapa yang mengubah.
- Jenis pergerakan:

| Jenis | Kapan | Otomatis / manual |
|---|---|---|
| Stok awal | Obat baru dibuat, atau saldo awal saat fitur diaktifkan | Otomatis |
| Keluar (resep) | Rekam medis disimpan dengan resep, ada tautan ke rekam medisnya | Otomatis |
| Stok masuk | Pembelian / penerimaan barang; bisa sekaligus memperbarui tanggal kedaluwarsa dan harga beli | Manual |
| Retur / pengembalian | Obat kembali ke stok, termasuk dari refund penuh | Manual / otomatis |
| Penyesuaian (stok opname) | Isi jumlah fisik di rak; selisih dicatat otomatis | Manual |
| Dibuang | Rusak atau kedaluwarsa | Manual |

- Keterangan wajib diisi untuk input manual (mis. nomor faktur, alasan).
- Stok tidak bisa menjadi minus.
- **Perubahan perilaku:** kolom stok di form **Edit Obat** sekarang hanya tampilan. Stok diubah lewat Kartu Stok supaya setiap perubahan tercatat.
- Hak akses baru *Stok masuk, retur, stok opname & obat dibuang* (`medicines.stock`). Role yang sebelumnya bisa mengelola obat (mis. Apoteker) otomatis mendapat hak ini saat migrasi.

## 3. Audit Log

**Menu:** Pengaturan → **Audit Log** (hak akses: *Lihat audit log*)

- Mencatat siapa, kapan, dari IP mana, dan apa yang berubah untuk: pasien, dokter, obat, layanan, antrian, rekam medis, pembayaran, refund, user, role, dan pengaturan klinik.
- Aktivitas yang dicatat: dibuat, diubah (nilai sebelum dan sesudah), diarsipkan, dipulihkan, login, logout, dan login gagal.
- Filter: user, jenis aktivitas, jenis data, rentang tanggal, dan kata kunci. Klik **#id** untuk melihat seluruh riwayat satu data.
- Password tidak pernah disimpan. Perubahan password hanya ditulis "(diubah)".
- Log hanya bisa dibaca; tidak ada tombol edit atau hapus.

## 4. Refund Pembayaran

**Lokasi:** Pembayaran → Detail Pembayaran → tombol **Refund** (hak akses baru: *Refund pembayaran*)

- Refund **penuh** atau **sebagian**, dengan alasan wajib dan metode pengembalian (cash, transfer, dll.).
- Refund bisa dilakukan beberapa kali sampai total pembayaran habis.
- Status:
  - refund sebagian → "Lunas (refund sebagian)",
  - refund penuh → "Refund".
- Opsi **kembalikan obat ke stok** tersedia pada refund penuh dan tercatat di Kartu Stok sebagai retur.
- Riwayat refund tampil di halaman detail pembayaran.
- Setelah refund penuh, antrian bisa ditagih ulang (tombol Pembayaran muncul lagi).
- Pembayaran yang sudah lunas tidak bisa lagi dibatalkan lewat ubah status atau dihapus; gunakan Refund.
- **Laporan pendapatan** (dashboard, notifikasi, laporan pembayaran, harian, bulanan, tahunan) sekarang menghitung **pendapatan bersih**: pembayaran pada tanggal bayar dikurangi refund pada tanggal refund. Daftar refund tampil di laporan.
- Refund tidak diberikan ke role mana pun secara default selain Administrator. Aktifkan lewat Manajemen Role bila kasir boleh melakukan refund.

---

## Hak akses baru

| Kunci | Nama di Manajemen Role | Default |
|---|---|---|
| `archive.manage` | Arsip data: lihat & pulihkan | Administrator |
| `audit.view` | Lihat audit log | Administrator |
| `payments.refund` | Refund pembayaran | Administrator |
| `medicines.stock` | Stok masuk, retur, stok opname & obat dibuang | Administrator + role yang punya "Tambah & edit data obat" |

## Perubahan database (4 migrasi)

1. `2026_11_01_000001_add_soft_deletes_to_clinic_tables`: kolom `deleted_at` di patients, doctors, medicines, services, appointments.
2. `2026_11_01_000002_create_stock_movements_table`: tabel kartu stok, ditambah saldo awal untuk semua obat yang ada.
3. `2026_11_01_000003_create_audit_logs_table`: tabel audit log.
4. `2026_11_01_000004_add_refunds_to_payments`: kolom `refunded_amount`, status pembayaran menjadi teks (menambah status `refunded`), tabel `payment_refunds`, dan hak `medicines.stock` untuk role pengelola obat.

Data lama tidak diubah, kecuali penambahan saldo awal kartu stok dan hak akses di atas.

## Cara deploy

```bash
# backup database dulu (phpMyAdmin → Export)
git pull
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan optimize:clear
```

## Pengujian yang sudah dilakukan

- Tes otomatis sementara: 8 tes, 273 pengecekan, lulus di SQLite dan MySQL 8.
- Migrasi dijalankan, di-rollback, dan dijalankan ulang pada salinan backup produksi tanpa error.
- Setelah migrasi pada salinan itu, saldo kartu stok setiap obat sama dengan stoknya.
- Semua halaman menu dibuka untuk setiap role pada salinan data produksi.
- Refund dan stok masuk dicoba pada data salinan tersebut (lalu dibatalkan).
- Belum diuji di browser sungguhan.

## Pengaman tes

`phpunit.xml` sekarang memaksa tes memakai database SQLite di memori, karena `.env` lokal mengarah ke database hosting. Dengan begitu, menjalankan tes tidak akan pernah menghapus data asli.

---

# Fase 1: Alur Pendaftaran → Perawat → Dokter
Branch: `feature/alur-perawat`. Rencana lengkap: `docs/RENCANA-PENDAFTARAN.md`.

## Alur baru
1. **Pendaftaran** (menu Pendaftaran → Buat Antrian)
   - Cari pasien dengan **nama, NIK, atau No. RM** (ketik minimal 2 karakter). Ada tombol **Pasien Baru**; setelah disimpan, Anda langsung kembali ke form pendaftaran dengan pasien itu terpilih.
   - Pilih **perawat** yang menangani. Wajib diisi bila sudah ada user perawat.
   - **Jam daftar** dan **petugas pendaftaran** tercatat otomatis dari user yang login.
   - Dokter dan keluhan **tidak** diisi lagi di pendaftaran.
   - Satu pasien tidak bisa punya dua antrian yang belum selesai pada tanggal yang sama.
2. **Perawat** (menu Perawat → Pemeriksaan Perawat)
   - Daftar pasien hari ini yang menunggu perawat. Filter **Pasien Saya** menampilkan pasien yang ditugaskan ke perawat yang login.
   - Tombol **Panggil** memanggil pasien ke Ruang Perawat (suara + Display TV).
   - Form perawat: keluhan utama, anamnesa, catatan alergi, tanda vital (termasuk SpO2), **triage** (Merah/Kuning/Hijau), **poli** dan **dokter** tujuan, catatan untuk dokter.
   - Pilihan dokter disaring sesuai poli. Dokter tanpa poli bisa dipilih di poli mana pun.
   - **Simpan & Kirim ke Dokter** mengubah status menjadi *Menunggu Dokter*. Data perawat masih bisa diubah sampai dokter menyimpan rekam medis.
3. **Dokter** (menu Tindakan Dokter → Pasien Menunggu)
   - Daftar diurutkan: sedang diperiksa, lalu triage paling gawat, lalu nomor antrian.
   - Akun dokter yang dihubungkan ke data dokter (Manajemen User → *Terhubung ke Data Dokter*) hanya melihat pasiennya sendiri, dengan pilihan *Semua Dokter*.
   - **Satu halaman pemeriksaan**: info pasien, data perawat, riwayat kunjungan, lalu form diagnosis, tindakan, resep, layanan, catatan. Anamnesa dan tanda vital terisi dari data perawat dan bisa dikoreksi.
   - Pasien yang belum melewati perawat tetap bisa diperiksa; dokter pemeriksa dipilih di form.
4. **Edit Rekam Medis** (tombol **Edit** di detail rekam medis, hak akses *Edit rekam medis yang sudah disimpan*)
   - Boleh dilakukan oleh dokter pemeriksa, Administrator, atau user yang tidak terhubung ke dokter (sesuai role).
   - Teks klinis (anamnesa, diagnosis, tanda vital, tindakan, catatan) bisa diedit kapan saja.
   - Obat dan layanan hanya bisa diubah **sebelum ada pembayaran**. Setelah dibayar, kasir melakukan Refund dulu.
   - Selisih jumlah obat otomatis tercatat di Kartu Stok (tambah = keluar resep, kurang = retur). Siapa dan kapan mengedit tampil di detail rekam medis; detail perubahan ada di Audit Log.
5. **Kasir**: kasir yang menerima pembayaran tercatat (`cashier_id`) dan tampil di struk serta detail pembayaran. Pembayaran lama menampilkan "-".

## Status antrian
| Status | Arti |
|---|---|
| Menunggu Perawat | Baru didaftarkan |
| Di Perawat | Sudah dipanggil perawat |
| Menunggu Dokter | Data perawat lengkap, poli & dokter sudah ditentukan |
| Diperiksa Dokter | Sudah dipanggil dokter |
| Selesai | Rekam medis tersimpan, lanjut ke kasir |
| Dibatalkan | Batal |

## Master Poli
- Menu Master Data → **Poli** (hak akses *Kelola master poli*). Isi awal: Poli Umum dan Poli KIA / Kebidanan.
- Dokter dihubungkan ke poli lewat Dokter → Edit. Poli yang dihapus masuk Arsip Data.

## Role & hak akses baru
- Hak akses baru: *Pemeriksaan perawat*, *Edit rekam medis*, *Kelola master poli*.
- Role baru: **Perawat** dan **Pendaftaran & Kasir** (gabungan pendaftaran + kasir). Role Dokter otomatis mendapat *Edit rekam medis*. Semua tetap bisa diubah di Manajemen Role.
- User yang sudah tercatat di pendaftaran, pemeriksaan perawat, pembayaran, atau edit rekam medis **tidak bisa dihapus**, cukup dinonaktifkan. Ini menjaga data untuk penggajian/absensi nanti.

## Display TV & panggilan suara
- Display menampilkan tujuan panggilan: *Ruang Perawat* atau *Poli - Dokter*.
- Panggil ulang pasien yang sama juga diumumkan ulang di Display TV.

---

# Absensi Karyawan (lokasi + jadwal shift)
Branch: `feature/absensi`.

## Siapa yang absen
Karyawan adalah user **aktif** yang role-nya punya hak akses *Absen masuk/pulang* (`attendance.self`). Secara bawaan: Dokter, Perawat, Apoteker, Kasir, Staff Pendaftaran, dan Pendaftaran & Kasir. Administrator tidak termasuk.

## Menu (bagian "Absensi Karyawan")
| Menu | Hak akses | Isi |
|---|---|---|
| Absensi Saya | `attendance.self` | Tombol Absen Masuk / Absen Pulang, jadwal 14 hari ke depan, riwayat per bulan |
| Jadwal Karyawan | `attendance.manage` | Jadwal mingguan: pilih shift atau Libur per karyawan per hari, filter per bagian, tombol **Salin dari Minggu Lalu** |
| Shift Kerja | `attendance.manage` | Nama shift, jam mulai/selesai, toleransi terlambat, warna. Isi awal: Pagi 07:00-14:00, Siang 14:00-21:00, Malam 21:00-07:00 |
| Laporan Absensi | `attendance.report` | Rekap per karyawan, detail harian, koreksi, export Excel (CSV) |
| Pengaturan Absensi | `attendance.manage` | Titik lokasi klinik, radius, akurasi GPS, batas absen paling awal |

## Cara absen
1. Karyawan login dengan akunnya sendiri lalu buka **Absensi Saya** (bisa dari HP).
2. Tekan **Absen Masuk**. Browser meminta izin lokasi, lalu membaca GPS.
3. Absen diterima jika:
   - ada jadwal hari itu, dan sekarang dalam jendela absen (mulai *X menit* sebelum shift sampai shift selesai);
   - jarak ke titik klinik ≤ radius (bawaan 100 m);
   - akurasi GPS cukup (bawaan ±100 m).
4. Jam absen memakai **jam server**, bukan jam HP.
5. **Absen Pulang** bisa sampai 6 jam setelah shift selesai. Shift malam yang selesai besok pagi tetap tercatat di tanggal mulai shift.

## Aturan status
| Status | Arti |
|---|---|
| Hadir | Absen masuk sebelum jam mulai + toleransi |
| Terlambat | Absen masuk melewati jam mulai + toleransi. Menit terlambat dihitung dari jam mulai |
| Izin / Sakit / Cuti | Dicatat admin di Laporan Absensi → Koreksi |
| Alpa | Ada jadwal, shift sudah lewat, tanpa absen atau keterangan |

Laporan juga menandai **pulang cepat** (menit sebelum shift selesai) dan **tidak absen pulang**.

## Koreksi oleh admin
- Dari Laporan Absensi, klik ikon edit pada baris: pilih status Hadir (isi jam masuk/pulang), Izin, Sakit, Cuti, Alpa, atau hapus catatan.
- Alasan wajib diisi. Catatan ditandai **manual** dan siapa yang mengoreksi tercatat. Perubahan juga masuk Audit Log.

## Pengaturan awal (wajib sekali)
1. Buka **Pengaturan Absensi** dari HP saat berada di klinik, tekan **Pakai Lokasi Saya Sekarang**, lalu Simpan.
2. Atur shift di **Shift Kerja** bila jamnya berbeda.
3. Isi **Jadwal Karyawan** per minggu. Minggu berikutnya cukup tekan **Salin dari Minggu Lalu** lalu sesuaikan.

## Batasan
- Lokasi butuh HTTPS dan izin lokasi di browser.
- Aplikasi web tidak bisa sepenuhnya mencegah aplikasi pemalsu lokasi (fake GPS). Jarak, akurasi, IP, dan perangkat setiap absen disimpan agar bisa dicek.
- Satu karyawan satu shift per hari.
- User yang sudah punya data absensi tidak bisa dihapus, cukup dinonaktifkan.

---

# Penggajian (gaji bulanan, uang duduk, fee tindakan)
Branch: `feature/penggajian`.

## Menu (bagian "Penggajian")
| Menu | Hak akses | Isi |
|---|---|---|
| Penggajian | `payroll.manage` | Pilih bulan → Hitung Gaji → cek slip → Kunci → Tandai Sudah Dibayar. Export Excel (CSV) |
| Pengaturan Gaji | `payroll.manage` | Skema gaji per karyawan |
| Tarif Fee Tindakan | `payroll.manage` | Fee dokter per layanan: default semua dokter + tarif khusus per dokter |
| Slip Gaji Saya | `payroll.self` | Karyawan melihat/cetak slipnya sendiri (setelah dikunci) |

## Skema gaji per karyawan
- **Gaji pokok** per bulan (isi 0 bila dokter hanya dibayar uang duduk + fee).
- **Uang duduk** per shift hadir, dari Absensi. Hadir terlambat tetap dibayar penuh.
- **Fee tindakan** (centang untuk dokter/bidan). Akun harus terhubung ke data dokter di Manajemen User.
- **Tunjangan tetap** per bulan.
- **Potongan alpa**: gaji pokok ÷ jumlah shift terjadwal × shift alpa. Izin, sakit, cuti tidak dipotong.
- **Potongan terlambat**: Rp per kejadian dan/atau Rp per menit (isi 0 bila tidak ada).
- Hanya karyawan yang sudah diatur gajinya yang ikut dihitung.

## Fee tindakan dokter
- Per layanan: **nominal** (Rp per tindakan) atau **persen** dari harga layanan yang ditagih.
- Tarif default berlaku untuk semua dokter. Tarif khusus per dokter menggantikan default; kosongkan untuk memakai default.
- Dihitung dari baris layanan di pembayaran **lunas** pada bulan itu, untuk kunjungan dengan dokter tersebut. Pembayaran yang direfund penuh tidak dihitung. Obat tidak memberi fee.
- Rincian per tindakan (tanggal, invoice, pasien, layanan, tarif, fee) ada di slip.

## Alur bulanan
1. **Hitung Gaji** untuk satu bulan → semua slip berstatus *Draft*.
2. Buka slip untuk menambah **bonus/potongan manual** (lembur, kasbon, dll.). Tombol **Hitung Ulang** mengambil data absensi & tindakan terbaru dan tetap mempertahankan bonus/potongan manual.
3. **Kunci** → slip tidak berubah lagi dan muncul di *Slip Gaji Saya*. Bisa **Buka Kunci** bila perlu koreksi.
4. **Tandai Sudah Dibayar** → periode final, tidak bisa diubah.

Semua angka disimpan di slip saat dihitung, jadi perubahan tarif atau gaji setelah dikunci tidak mengubah slip lama. Perubahan pengaturan dan slip tercatat di Audit Log.

---

# Surat Medis (Keterangan Sehat, Keterangan Sakit, Rujukan)
Branch: `feature/surat-medis`.

## Tempat
- Menu **Tindakan Dokter → Surat Medis** (hak akses *Lihat & cetak surat medis*). Berisi daftar surat, filter jenis, pencarian nomor/nama/NIK/No. RM, dan tombol buat untuk setiap jenis.
- Tombol **Buat Surat** juga ada di **detail rekam medis** (data terisi otomatis dari pemeriksaan) dan di **detail pasien**.
- Membuat, mengedit, dan membatalkan butuh hak akses *Buat, edit & batalkan surat medis*. Role Dokter otomatis mendapat keduanya.

## Jenis surat
| Jenis | Isi yang diisi | Nomor |
|---|---|---|
| Surat Keterangan Sehat | Keperluan (wajib), tanda vital (TB/BB/TD/nadi/suhu dicetak) | `001/SKBS/XI/2026` |
| Surat Keterangan Sakit | Lama istirahat (hari) + tanggal mulai; tanggal selesai dihitung otomatis. Diagnosis bisa ditampilkan atau disembunyikan (bawaan disembunyikan) | `001/SKS/XI/2026` |
| Surat Rujukan | Faskes tujuan (wajib), poli/dokter spesialis tujuan, anamnesa & pemeriksaan, diagnosis sementara (wajib), terapi yang sudah diberikan, alasan dirujuk (wajib) | `001/RUJ/XI/2026` |

- Nomor urut per jenis per tahun, dengan bulan dalam angka Romawi.
- Bila dibuat dari rekam medis: diagnosis, keluhan/anamnesa, tanda vital, serta tindakan dan obat (untuk rujukan) terisi otomatis.

## Cetak
- Ukuran A4 dengan kop klinik dari Profil Klinik, data pasien (nama, No. RM, NIK, TTL, umur, jenis kelamin, alamat), serta tanda tangan dokter/bidan beserta nomor SIP.
- Lama istirahat ditulis dengan angka dan huruf, misalnya "3 (tiga) hari".

## Edit & pembatalan
- Surat bisa diedit. Nomor dan jenis tidak berubah, dan perubahan tercatat di Audit Log.
- Surat yang salah **dibatalkan** dengan alasan, bukan dihapus. Hasil cetaknya diberi tanda "DIBATALKAN".

---

# Fase 2–4: Poli Penunjang, Struk/Invoice, Farmasi
Branch: `feature/fase-2-4`.

## Poli Penunjang (Lab, Radiologi, EKG)
- Layanan sekarang punya **Kategori** (Konsultasi / Tindakan / Penunjang) dan **Poli/Unit**. Poli penunjang bawaan: Laboratorium, Radiologi / Rontgen, EKG.
- **Order penunjang** (hak akses *Pesan pemeriksaan penunjang*): tombol labu (flask) di Antrian Hari Ini, tombol **Order** di kartu Penunjang pada detail antrian, halaman perawat, dan halaman pemeriksaan dokter. Asal pesanan (pendaftaran/perawat/dokter) dan pemesannya tercatat.
- **Menu Tindakan Dokter → Poli Penunjang**: daftar pemeriksaan per tanggal dan unit. Petugas mengisi hasil, meng-upload file (PDF/JPG/PNG, maks. 10 MB), lalu **Simpan & Selesai**.
- File hasil disimpan **tertutup** di `storage/app/private`, tidak bisa dibuka lewat link langsung. File hanya bisa dibuka user dengan hak akses penunjang atau rekam medis.
- Hasil tampil di halaman dokter, detail rekam medis, dan detail antrian.
- **Tagihan**: semua order yang tidak dibatalkan otomatis masuk pembayaran. Pasien yang datang **khusus penunjang** (tanpa dokter): setelah semua hasil selesai, tekan **Ke Kasir** / **Selesai (Khusus Penunjang)**.
- Order bisa dibatalkan (dengan alasan) selama belum selesai dan belum dibayar.
- Role baru **Petugas Penunjang** (analis/radiografer).
- **Backup**: menu Backup hanya mencadangkan database. Folder `storage/app/private` (file hasil) perlu dibackup terpisah dari File Manager hosting.

## Struk & Invoice jadi satu
- Satu tampilan cetak untuk struk dan invoice, dengan pilihan kertas **58 mm / 80 mm / A4** dan tombol **Sembunyikan rincian** (hanya total bayar) langsung di halaman cetak.
- Pengaturan bawaan di **Profil Klinik → Struk / Invoice**: ukuran kertas, tampilkan rincian, tampilkan nama dokter.
- Tombol "Cetak Struk" membuka kertas bawaan; "Cetak Invoice" membuka A4.

## Farmasi
- **Data obat lebih lengkap**: nama generik, bentuk sediaan, kekuatan, golongan (bebas, bebas terbatas, keras, psikotropika, narkotika, dll.), lokasi rak, pabrik, barcode, status. Semua tampil di Kartu Stok bersama 5 pembelian terakhir.
- **Supplier** (hak akses *Kelola data supplier*).
- **Penerimaan Barang** (hak akses *Penerimaan barang*): input faktur supplier dengan banyak obat, qty, harga beli, kedaluwarsa, dan no. batch.
  - Stok bertambah otomatis dan tercatat di Kartu Stok (tautan "(penerimaan)").
  - Harga beli obat diperbarui.
  - Tanggal kedaluwarsa memakai yang **paling dekat** selama stok lama masih ada, supaya peringatan tidak terlewat.
  - Faktur yang sudah disimpan tidak diedit. Bila salah, gunakan Retur.
- **Retur ke Supplier** (hak akses *Retur barang ke supplier*): dari faktur atau tanpa faktur, dengan alasan wajib. Retur dari faktur tidak bisa melebihi jumlah yang diterima. Stok berkurang dengan jenis **Retur ke supplier**.
- **Obat Racikan** di form dokter (tombol **Tambah Racikan**): nama racikan, jumlah (bungkus/kapsul), aturan pakai, biaya racik, dan komponen obat.
  - Stok dikurangi **per komponen** dan tercatat di Kartu Stok.
  - Harga = jumlah (qty komponen × harga jual) + **biaya racik**.
  - Biaya racik bawaan diatur di **Profil Klinik → Farmasi** dan bisa diubah per resep. Tarif yang berlaku saat resep dibuat disimpan, jadi perubahan tarif tidak mengubah resep atau tagihan lama.
  - Di tagihan, racikan tampil sebagai satu baris "Racikan: nama (jumlah)". Refund penuh dengan "kembalikan stok" mengembalikan semua komponennya.
  - Racikan tampil di detail/cetak rekam medis, detail antrian, dan terisi otomatis di surat rujukan.
- **Dashboard Farmasi** (hak akses *Dashboard farmasi*): jumlah stok menipis, akan kedaluwarsa, sudah kedaluwarsa, nilai persediaan (stok × harga beli), daftar obat perlu perhatian, resep hari ini, obat paling sering keluar 30 hari, penerimaan terakhir.
- **Notifikasi lonceng**: obat kedaluwarsa yang masih ada stok, obat yang akan kedaluwarsa dalam N hari (atur di Profil Klinik, bawaan 30 hari), dan stok menipis. Dihitung otomatis tanpa cron, diperbarui tiap 5 menit.
- Role Apoteker otomatis mendapat semua hak akses farmasi di atas.
