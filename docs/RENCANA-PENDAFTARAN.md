# Rencana Perubahan Alur Pendaftaran → Perawat → Dokter → Penunjang → Farmasi → Kasir

Sumber: `Pendaftaran.docx` (31/10/2026) dan 3 screenshot di dalamnya:

- Form "Buat Antrian Baru": No. Antrian, Pasien, Dokter, Tanggal, Waktu, Keluhan.
- Form Rekam Medis: Anamnesa, Diagnosis, Tanda Vital, Tindakan, Resep, Layanan, Catatan.
- Struk pembayaran dengan bagian RINCIAN.

Status dokumen: **DISETUJUI 31/10/2026.**

| Fase | Status |
|------|--------|
| Fase 1 | **Selesai dikerjakan** di branch `feature/alur-perawat`, sudah diuji di salinan database produksi. Menunggu izin migrasi produksi. |
| Fase 2–4 | **Selesai dikerjakan** di branch `feature/fase-2-4`, sudah diuji di salinan database produksi. |

### Keputusan user

| Topik | Keputusan |
|-------|-----------|
| Nama perawat | **Dipilih petugas pendaftaran** saat mendaftarkan pasien (wajib). |
| Petugas pendaftaran & kasir | **Otomatis tercatat dari user yang login**: siapa yang mendaftarkan (`registered_by`) dan siapa kasir yang menerima pembayaran (`cashier_id`). Data ini nanti dipakai untuk **penggajian dan absensi**, jadi kolom pencatat petugas dikerjakan di Fase 1, termasuk `cashier_id` yang semula dijadwalkan di Fase 3. |
| Perawat yang benar-benar memeriksa | Tercatat juga dari user yang login di tahap perawat (`nursing_assessments.nurse_id`), karena bisa berbeda dari perawat yang dipilih saat daftar. |
| Biaya racik | Tarif diatur di Pengaturan dan **bisa diubah kapan saja**. Tarif yang berlaku **disimpan pada setiap resep/tagihan**, sehingga perubahan tarif tidak mengubah tagihan lama. |
| Pertanyaan lain di bagian 9 | Mengikuti saran (setuju semua). |
| Penggajian & absensi | **Belum dikerjakan** pada rencana ini. Fase 1 hanya menyiapkan datanya, yaitu siapa mengerjakan apa dan kapan. |

---

## 1. Ringkasan permintaan

| No | Bagian | Permintaan dari dokumen |
|----|--------|-------------------------|
| A1 | Pendaftaran | Tambah **Nama Perawat** |
| A2 | Pendaftaran | **Keluhan dihilangkan** dari form daftar |
| A3 | Pendaftaran | **Dokter dihilangkan** dari form daftar |
| A4 | Pendaftaran | **Jam otomatis** |
| A5 | Pendaftaran | Setelah daftar, pasien **masuk ke perawat dulu** |
| A6 | Pendaftaran | Cari pasien dengan **NIK** |
| A7 | Pendaftaran | Bagian pendaftaran bisa langsung memesan **layanan penunjang** (lab, rontgen, dll.) |
| A8 | Pendaftaran | **Kasir dan pendaftaran digabung** jadi satu petugas |
| B1 | Perawat | Tambah **user Perawat** |
| B2 | Perawat | Perawat mengisi **anamnesa** |
| B3 | Perawat | Perawat mengisi **tanda-tanda vital** |
| B4 | Perawat | Perawat mengisi **triage, nama poli, nama dokter** |
| B5 | Perawat | Perawat bisa memesan layanan penunjang |
| C1 | Dokter | Dokter mengisi **obat dan tindakan** |
| C2 | Dokter | Data dari perawat tampil, sehingga dokter melihat semuanya **dalam satu halaman** |
| C3 | Dokter | **Rekam medis bisa diedit** kalau salah input |
| C4 | Dokter | Dokter bisa memesan layanan penunjang |
| D1 | Farmasi | **Dashboard khusus farmasi** |
| D2 | Farmasi | **Pemasukan barang** (pembelian dari supplier) |
| D3 | Farmasi | **Retur barang** |
| D4 | Farmasi | Tampilan data obat **lebih detail** |
| D5 | Farmasi | **Obat racikan** dengan harga berbeda |
| D6 | Farmasi | **Notifikasi obat kedaluwarsa dan stok menipis** |
| E1 | Penunjang | **Poli penunjang** (rontgen, EKG, dll.) |
| E2 | Penunjang | **Upload hasil** pemeriksaan penunjang |
| F1 | Kasir | **Invoice dan struk dijadikan satu** |
| F2 | Kasir | **Pengaturan untuk menyembunyikan rincian** di struk, sehingga hanya total bayar yang tampil |

---

## 2. Kondisi sistem sekarang (hasil analisa kode)

| Bagian | Kondisi sekarang | Dampak terhadap permintaan |
|--------|------------------|----------------------------|
| Antrian (`appointments`) | `doctor_id` **wajib** (NOT NULL). `complaint` **wajib**. `appointment_time` diisi manual. Status: `waiting → in_progress → completed / cancelled`. | Perlu migrasi: dokter dan keluhan dibuat opsional, plus status baru untuk tahap perawat. |
| Form daftar | Select2 hanya menyaring data pasien yang sudah dimuat semua ke halaman. Endpoint `patients/api/search` sebenarnya sudah mencari nama, No. RM, **dan NIK**, tapi tidak dipakai. | Cukup sambungkan Select2 ke endpoint itu (AJAX). Halaman juga jadi lebih ringan karena tidak memuat semua pasien. |
| Pasien | Kolom `nik` sudah ada (unik, 16 digit). | Tidak perlu migrasi. |
| Perawat | **Belum ada** role perawat, tahap perawat, maupun triage. Tanda vital diisi dokter di form rekam medis. | Perlu dibuat tahap baru. |
| Poli | **Belum ada** tabel poli. Dokter hanya punya `specialization` (teks bebas). | Perlu tabel `polis`. |
| Rekam medis | Tidak ada fitur edit. Satu antrian hanya boleh punya satu rekam medis. Resep dan layanan disimpan sebagai JSON. Saat disimpan, stok langsung berkurang dan antrian otomatis menjadi `completed`. Riwayat perubahan sudah tercatat lewat Audit Log. | Edit harus menghitung selisih stok lewat Kartu Stok. |
| Layanan | Tidak ada kategori, jadi layanan penunjang tidak bisa dibedakan dari layanan lain. Belum ada upload hasil pemeriksaan. | Perlu kolom kategori, tabel order penunjang, dan tabel file hasil. |
| Obat | `min_stock` dan `expired_date` (satu tanggal per obat) sudah ada. Kartu Stok sudah mendukung masuk, retur, opname, dan buang. Halaman stok menipis sudah ada. | Belum ada supplier, faktur pembelian, racikan, maupun notifikasi di lonceng. |
| Kasir | Template invoice (A4) dan struk (thermal) terpisah. Baris "Kasir" di struk menampilkan **user yang sedang membuka struk**, bukan kasir yang menerima pembayaran (bug kecil). Pengaturan klinik hanya punya 6 kunci. | Template perlu digabung, ditambah pengaturan baru, dan kolom `cashier_id`. |
| Hak akses | RBAC fleksibel sudah ada (Manajemen Role). | Role gabungan "Pendaftaran + Kasir" cukup dibuat dari menu Role. Tidak perlu kode baru. |
| Akun dokter | Tabel `users` **tidak terhubung** ke tabel `doctors`. | Supaya "Pasien Menunggu" hanya menampilkan pasien milik dokter yang login, user perlu dihubungkan ke data dokter. |

Ada risiko teknis penting. Halaman yang memanggil `->doctor->name` tanpa pengaman berjumlah **lebih dari 10 view**, di antaranya struk, cetak rekam medis, detail pasien, dashboard, display TV, dan antrian. Setelah dokter boleh kosong saat daftar, semua view itu harus diamankan agar tidak error.

---

## 3. Alur baru yang diusulkan

```
[Pendaftaran/Kasir]                [Perawat]                     [Dokter]                    [Farmasi]        [Kasir]
Cari pasien (Nama/NIK/RM)  ──►  Panggil pasien            ──►  Satu halaman:          ──►  Siapkan obat ──► Bayar
Jam otomatis                    Anamnesa + keluhan              data pasien + perawat      & racikan         (struk/invoice
(opsional) pesan penunjang      Tanda vital                     + riwayat + hasil          (opsional)        satu template)
                                Triage (warna)                  penunjang
                                Pilih poli + dokter             Diagnosis, tindakan,
                                (opsional) pesan penunjang      resep, racikan
                                                                (opsional) pesan penunjang
                                                                Edit RM jika salah

                    Pasien yang hanya datang untuk penunjang (lab/rontgen) bisa langsung:
                    Pendaftaran ──► Poli Penunjang (input hasil + upload) ──► Kasir
```

### Status antrian baru

| Status | Arti | Diubah oleh |
|--------|------|-------------|
| `waiting` | Menunggu perawat | Pendaftaran |
| `screening` | Sedang diperiksa perawat | Perawat (tombol Panggil) |
| `ready` | Menunggu dokter (data perawat sudah lengkap) | Perawat (tombol Simpan & Kirim ke Dokter) |
| `in_progress` | Sedang diperiksa dokter | Dokter (tombol Panggil) |
| `completed` | Selesai diperiksa, menunggu farmasi/kasir | Dokter (simpan rekam medis) |
| `cancelled` | Batal | Pendaftaran/Admin |

Antrian lama yang sudah `completed` tidak berubah. Kolom `status` diubah dari `enum` menjadi `string(20)` agar status baru bisa ditambah tanpa `ALTER ENUM` lagi. Validasi status tetap dijaga di model.

---

## 4. Rincian rencana per fase

Pekerjaan dibagi 4 fase. Setiap fase bisa dipakai sendiri, diuji, lalu di-deploy, sehingga risiko kecil dan Anda bisa melihat hasilnya bertahap.

### FASE 1 — Pendaftaran, Perawat, Dokter (inti)

**1.1 Master Poli** (baru)

- Tabel `polis` dengan kolom: `id`, `code`, `name`, `type` (`umum` / `penunjang`), `status`, timestamps, soft delete.
- Isi awal: Poli Umum, Poli KIA/Kebidanan, Poli Gigi (bisa diubah). Isi awal untuk poli penunjang: Laboratorium, Radiologi/Rontgen, EKG.
- Tabel `doctors` diberi kolom `poli_id` (nullable).
- Menu baru "Master Data → Poli" dengan permission `polis.manage`.

**1.2 Perubahan tabel antrian** (migrasi `appointments`)

- `doctor_id` diubah menjadi **nullable**. Dokter diisi perawat.
- `complaint` diubah menjadi **nullable**. Keluhan dipindah ke tahap perawat.
- Tambah kolom `poli_id` (nullable, FK `polis`).
- Tambah kolom `nurse_id` (nullable, FK `users`), yaitu perawat yang menangani.
- Tambah kolom `registered_by` (nullable, FK `users`), yaitu petugas pendaftaran.
- `status` diubah ke `string(20)` dengan status baru sesuai bagian 3.

**1.3 Form Pendaftaran baru**

- Field yang dihapus: Dokter, Keluhan, Waktu manual.
- Jam daftar diisi otomatis (`now()`) dan ditampilkan read-only.
- Pencarian pasien dengan Select2 AJAX ke `patients/api/search`, berdasarkan Nama, **NIK**, atau No. RM. Hasil menampilkan "Nama — NIK — No. RM".
- Tombol "+ Pasien Baru" untuk pasien yang belum terdaftar.
- **Nama Perawat**: dropdown user ber-role perawat yang opsional. Jika dikosongkan, terisi otomatis dengan perawat yang memanggil pasien. (Perlu konfirmasi, lihat pertanyaan 9.1.)
- (Opsional) Checklist **Layanan Penunjang** langsung dari pendaftaran. Fitur ini aktif di Fase 2.
- Aturan cek ganda: pasien yang sama tidak boleh punya 2 antrian **aktif** di tanggal yang sama. Kunjungan kedua setelah kunjungan pertama selesai tetap boleh.

**1.4 Role & halaman Perawat** (baru)

- Role baru `nurse` (Perawat) dengan permission: `patients.view`, `appointments.view`, `appointments.call`, `nursing.manage`, `medical_records.view`, `support.order`.
- Menu "Pemeriksaan Perawat" berisi daftar antrian `waiting`/`screening` hari ini, diurutkan menurut triage lalu nomor antrian.
- Tabel baru `nursing_assessments`, satu per antrian:
  - `appointment_id` (unik), `patient_id`, `nurse_id`
  - `chief_complaint` (keluhan utama), `anamnesa` (riwayat penyakit sekarang/dahulu), `allergy_note`
  - Tanda vital: `blood_pressure`, `body_temperature`, `pulse_rate`, `respiratory_rate`, `height`, `weight`, `spo2` (baru, opsional)
  - `triage_level`: `merah` (gawat darurat), `kuning` (mendesak), `hijau` (tidak mendesak)
  - `poli_id`, `doctor_id` (tujuan), `notes`
- Saat perawat menyimpan, antrian berubah menjadi `ready` dan diisi `poli_id` serta `doctor_id`, lalu pasien muncul di daftar dokter.
- Perawat bisa mengedit data perawat selama dokter belum menyimpan rekam medis.
- Validasi tanda vital memakai aturan yang sudah ada sekarang (format 120/80, rentang suhu, dan seterusnya).

**1.5 Halaman Dokter satu layar**

- "Pasien Menunggu" menampilkan antrian `ready`/`in_progress`. Jika user dokter terhubung ke data dokter, daftar disaring otomatis ke pasiennya sendiri.
  - Untuk itu ditambah kolom `users.doctor_id` (nullable) yang diatur di Manajemen User.
- Isi halaman pemeriksaan, dari atas ke bawah:
  1. Identitas pasien (Nama, No. RM, NIK, umur, alergi, golongan darah)
  2. **Kartu data perawat**: keluhan, anamnesa, tanda vital, warna triage, nama perawat. Dokter bisa mengoreksi data ini.
  3. Riwayat kunjungan sebelumnya, ringkas, bisa dibuka
  4. Hasil penunjang (aktif di Fase 2)
  5. Input dokter: **Diagnosis**, **Tindakan**, **Resep obat**, **Racikan** (aktif di Fase 4), **Layanan/Tindakan berbayar**, Catatan
- Saat rekam medis disimpan, data tanda vital dan anamnesa dari perawat **disalin** ke rekam medis. Dengan begitu halaman cetak, riwayat, dan laporan pasien yang sudah ada tetap berjalan tanpa diubah.

**1.6 Edit Rekam Medis**

- Route baru `medical-records/{id}/edit` dan `PUT medical-records/{id}`, dengan permission baru `medical_records.edit`.
- Aturan:
  - **Teks klinis** (anamnesa, diagnosis, tindakan, tanda vital, catatan) bisa diedit kapan saja oleh dokter dan admin.
  - **Obat dan layanan** hanya bisa diubah **sebelum dibayar**. Setelah lunas, kasir harus melakukan Refund dulu. Aturan ini menjaga uang dan stok tetap cocok.
  - Perubahan obat dihitung selisihnya. Jika jumlah bertambah, dicatat `out` di Kartu Stok. Jika berkurang, dicatat `return`. Stok tidak akan pernah selisih.
  - Setiap edit tercatat otomatis di **Audit Log** (data sebelum dan sesudah, siapa, kapan). Ini sudah ada lewat trait `Auditable`.
- Detail rekam medis menampilkan label "Diedit oleh X, tanggal Y".

**1.7 Penyesuaian lain Fase 1**

- Semua view yang memakai `->doctor->name` diberi pengaman (`?->` dan `?? '-'`).
- Display TV menampilkan tujuan panggilan, yaitu "Ruang Perawat" atau nama poli/dokter, sesuai tahapnya.
- Role gabungan **"Pendaftaran & Kasir"** dibuat sebagai role bawaan, berisi gabungan permission `staff` + `cashier`. Role ini tetap bisa diubah dari menu Role.
- Menu sidebar disesuaikan: Pendaftaran → Perawat → Dokter → Penunjang → Farmasi → Kasir.

### FASE 2 — Poli Penunjang & Upload Hasil

**2.1 Kategori layanan**

- Tabel `services` diberi kolom `category` (`konsultasi`, `tindakan`, `penunjang`) dan `poli_id` (nullable). Contoh: "Rontgen Thorax" berkategori penunjang di poli Radiologi.

**2.2 Order Penunjang** (tabel baru `support_orders`)

- Kolom: `appointment_id`, `patient_id`, `service_id`, `poli_id`, `ordered_by` (user), `ordered_from` (`pendaftaran`/`perawat`/`dokter`), `status` (`ordered` → `in_progress` → `done` / `cancelled`), `result_text`, `result_by`, `result_at`, `notes`.
- Order bisa dibuat dari Pendaftaran, Perawat, atau Dokter, sesuai permintaan A7, B5, dan C4.
- Menu "Poli Penunjang" berisi daftar order hari ini per poli. Petugas mengisi hasil dalam bentuk teks dan **upload file**.

**2.3 Upload hasil** (tabel baru `support_order_files`)

- Format yang diterima: PDF, JPG, PNG, ukuran maksimal 10 MB per file, bisa lebih dari satu file.
- File disimpan di **disk privat** (`storage/app/private/support-results`), **bukan** folder publik, karena data medis pasien bersifat rahasia.
- File diunduh lewat controller yang mengecek permission, sehingga file tidak bisa dibuka lewat link langsung.
- Hasil tampil di halaman dokter dan di riwayat pasien.

**2.4 Role** baru `support_staff` (Petugas Penunjang/Analis/Radiografer) dengan permission `support.view` dan `support.manage`.

**2.5 Kasir**: order penunjang yang tidak dibatalkan otomatis masuk ke tagihan. Pasien yang hanya datang untuk penunjang (tanpa rekam medis dokter) tetap bisa dibayar.

### FASE 3 — Kasir: Invoice & Struk jadi satu

**3.1 Satu template cetak** `payments/print` dengan pilihan ukuran:

- **Struk thermal** 58/80 mm (tampilan sekarang)
- **A4** (pengganti invoice)
- Route lama `invoice` dan `receipt` diarahkan ke template baru, sehingga link lama tidak putus.

**3.2 Pengaturan baru** di Profil Klinik:

| Kunci | Pilihan | Default |
|-------|---------|---------|
| `receipt_show_items` | Tampilkan rincian / Hanya total | Tampilkan rincian |
| `receipt_paper` | Thermal 58 mm / Thermal 80 mm / A4 | Thermal 80 mm |
| `receipt_show_doctor` | Ya / Tidak | Ya |

- Jika rincian disembunyikan, struk menampilkan satu baris saja, yaitu "Biaya Pemeriksaan & Pengobatan" dengan totalnya, ditambah Tunai, Kembali, dan Metode.
- Di halaman cetak ada checkbox "Tampilkan rincian" untuk mengubah tampilan **sekali cetak** tanpa mengubah pengaturan.
- Bug simpan checkbox di pengaturan (checkbox yang tidak dicentang tidak terkirim) ikut diperbaiki.

**3.3 Perbaikan nama kasir**

- Tabel `payments` diberi kolom `cashier_id`. Struk menampilkan kasir yang **menerima pembayaran**, bukan user yang membuka struk.
- Untuk pembayaran lama, struk menampilkan "-".

### FASE 4 — Farmasi

**4.1 Dashboard Farmasi** (tampil untuk user dengan permission `pharmacy.dashboard`):

- Kartu ringkasan: stok menipis, kedaluwarsa ≤ 30 hari, sudah kedaluwarsa, nilai persediaan (stok × harga beli).
- Tabel: resep hari ini, penerimaan barang terakhir, obat paling sering keluar dalam 30 hari.

**4.2 Supplier & Penerimaan Barang** (tabel baru)

- `suppliers`: nama, telepon, alamat, status.
- `purchases`: no. faktur, supplier, tanggal, total, catatan, user.
- `purchase_items`: obat, qty, harga beli, tanggal kedaluwarsa, subtotal.
- Saat penerimaan disimpan, stok bertambah lewat `Medicine::moveStock(..., 'in', $purchase)`, harga beli terbaru diperbarui, dan tanggal kedaluwarsa diperbarui.

**4.3 Retur Barang ke Supplier**

- Tabel `purchase_returns` + `purchase_return_items` yang mengacu ke faktur pembelian.
- Tipe Kartu Stok baru `supplier_return` (Retur ke supplier), dibedakan dari `return` yang sudah dipakai untuk retur dari pasien/refund.
- Stok tidak bisa diretur melebihi stok yang ada.

**4.4 Detail Obat** (kolom tambahan `medicines`, semua opsional):

- `generic_name` (nama generik/kandungan)
- `dosage_form` (tablet, sirup, salep, injeksi, puyer, dll.)
- `strength` (contoh 500 mg)
- `drug_class` (Bebas, Bebas Terbatas, Keras, Psikotropika, Narkotika)
- `rack_location` (letak rak)
- `manufacturer`
- `barcode`
- Halaman detail obat menampilkan semua info di atas, Kartu Stok, dan riwayat pembelian.

**4.5 Obat Racikan**

- Di form dokter ada tombol "+ Racikan", berisi nama racikan (contoh: "Puyer Batuk Anak"), jumlah bungkus/kapsul, aturan pakai, dan **komponen obat** (obat + jumlah).
- Harga racikan = jumlah (harga jual komponen × qty) + **biaya racik**.
- Biaya racik diatur di Pengaturan (`compounding_fee`), atau diisi per resep. (Perlu konfirmasi, lihat pertanyaan 9.6.)
- Stok dikurangi **per komponen** dan tercatat di Kartu Stok dengan keterangan nama racikan.
- Di tagihan, racikan tampil sebagai satu baris (contoh: "Racikan: Puyer Batuk Anak (10 bks)").
- Data disimpan di JSON `prescriptions` dengan `type: racikan` dan daftar `components`, sehingga tidak perlu memecah struktur resep lama.

**4.6 Notifikasi stok menipis & kedaluwarsa**

- Ikon **lonceng** di header menampilkan jumlah obat stok menipis, akan kedaluwarsa dalam ≤ 30 hari, dan sudah kedaluwarsa. Klik untuk membuka daftarnya.
- Hanya tampil untuk user dengan permission `medicines.view`.
- Dihitung langsung saat halaman dibuka (dengan cache 5 menit), jadi **tidak butuh cron** di hosting.
- Batas hari peringatan bisa diatur (`expiry_warning_days`, default 30).

**4.7 (Opsional) Antrian Farmasi**

- Daftar resep hari ini dengan tombol "Obat sudah diserahkan" untuk mencatat jam penyerahan obat. Fitur ini dikerjakan jika Anda membutuhkannya.

---

## 5. Ringkasan perubahan database

Semua migrasi bersifat **menambah**. Tidak ada kolom lama yang dihapus. Data lama tetap utuh.

| Fase | Migrasi |
|------|---------|
| 1 | `create_polis_table` |
| 1 | `add_poli_id_to_doctors` |
| 1 | `add_doctor_id_to_users` |
| 1 | `alter_appointments_for_nurse_flow` (doctor_id dan complaint nullable, poli_id, nurse_id, registered_by, status menjadi string) |
| 1 | `create_nursing_assessments_table` |
| 1 | `add_edited_by_to_medical_records` (`edited_by`, `edited_at`) |
| 2 | `add_category_poli_to_services` |
| 2 | `create_support_orders_table` |
| 2 | `create_support_order_files_table` |
| 3 | `add_cashier_id_to_payments` |
| 4 | `create_suppliers_table` |
| 4 | `create_purchases_tables` |
| 4 | `create_purchase_returns_tables` |
| 4 | `add_detail_columns_to_medicines` |

## 6. Permission & role baru

| Permission | Fungsi |
|------------|--------|
| `polis.manage` | Kelola master poli |
| `nursing.manage` | Isi pemeriksaan perawat dan triage |
| `medical_records.edit` | Edit rekam medis |
| `support.order` | Memesan layanan penunjang |
| `support.view` / `support.manage` | Melihat order penunjang / input hasil dan upload |
| `pharmacy.dashboard` | Dashboard farmasi |
| `suppliers.manage` | Kelola supplier |
| `purchases.manage` | Penerimaan barang |
| `purchases.return` | Retur ke supplier |

| Role baru | Isi |
|-----------|-----|
| `nurse` (Perawat) | Lihat pasien dan antrian, panggil antrian, `nursing.manage`, `support.order`, lihat rekam medis |
| `registration_cashier` (Pendaftaran & Kasir) | Gabungan role `staff` dan `cashier`, ditambah `support.order` |
| `support_staff` (Petugas Penunjang) | `support.view`, `support.manage`, lihat pasien |

Role lama tetap ada. Role dokter mendapat tambahan `medical_records.edit` dan `support.order`. Role apoteker mendapat tambahan `pharmacy.dashboard`, `medicines.stock`, `suppliers.manage`, `purchases.manage`, dan `purchases.return`. Semuanya masih bisa diubah lewat menu Manajemen Role.

## 7. Risiko & cara mengatasinya

| Risiko | Penanganan |
|--------|------------|
| Halaman error karena dokter kosong di antrian baru | Semua pemakaian `->doctor->` diaudit dan diberi pengaman, lalu diuji dengan antrian tanpa dokter. |
| Mengubah kolom `status` dan `doctor_id` di tabel yang sudah berisi data | Backup DB dulu. Migrasi diuji pada **salinan backup produksi** di MySQL lokal sementara sebelum dijalankan di hosting. |
| Stok selisih saat rekam medis diedit | Semua perubahan stok wajib lewat `Medicine::moveStock` (Kartu Stok). Ada tes khusus untuk skenario tambah, kurang, dan hapus obat. |
| Tagihan tidak cocok setelah rekam medis diedit | Obat dan layanan dikunci setelah lunas, sehingga harus lewat Refund. |
| File hasil penunjang bocor | Disimpan di disk privat dan diunduh lewat controller berpermission. Tipe dan ukuran file divalidasi. |
| File hasil penunjang tidak ikut backup | Menu Backup sekarang hanya membackup database. Folder `storage/app/private/support-results` perlu dibackup terpisah, atau fitur Backup ditambah opsi ZIP file (bisa dibahas). |
| Petugas bingung dengan alur baru | Fase dirilis bertahap. Panduan singkat per role ditambahkan ke `fiture.md`. |
| Racikan membuat struktur resep lebih rumit | Disimpan sebagai jenis baris baru di JSON yang sama. Resep lama tetap terbaca. |

## 8. Pengujian & deploy (setiap fase)

1. Kerjakan di branch baru, misalnya `feature/alur-perawat` (Fase 1), `feature/penunjang`, dan seterusnya.
2. Tes otomatis (SQLite in-memory). Skenario yang diuji:
   - Daftar tanpa dokter
   - Perawat menyimpan data lalu antrian menjadi `ready`
   - Dokter menyimpan rekam medis
   - Edit rekam medis dengan selisih stok
   - Edit ditolak setelah lunas
   - Upload file ditolak untuk user tanpa izin
   - Racikan mengurangi stok per komponen
   - Struk dengan rincian disembunyikan
3. Migrasi diuji pada **salinan backup produksi** di MySQL lokal sementara, lalu dicek bahwa semua halaman lama tetap terbuka.
4. Cek sintaks PHP, `route:list`, dan `view:cache`.
5. Commit dan push branch, lalu merge ke `main` setelah Anda cek.
6. **Backup DB produksi**, lalu migrasi produksi **setelah Anda izinkan**.
7. Verifikasi di produksi: jumlah data sebelum dan sesudah sama, stok tidak selisih.

Perkiraan waktu pengerjaan (kasar):

| Fase | Perkiraan |
|------|-----------|
| Fase 1 | 2–3 hari |
| Fase 2 | 1–2 hari |
| Fase 3 | 0,5–1 hari |
| Fase 4 | 2–3 hari |

## 9. Pertanyaan yang perlu Anda jawab sebelum mulai

1. **Nama Perawat di pendaftaran**: apakah petugas pendaftaran **memilih perawat** saat daftar, atau cukup **otomatis tercatat** dari perawat yang memanggil/memeriksa? *Saran: otomatis, dengan pilihan manual opsional.*
2. **Triage**: cukup 3 warna (Merah/Kuning/Hijau)? *Saran: ya, cukup untuk klinik.*
3. **Keluhan**: dipindah ke perawat (keluhan utama), bukan dihapus total? *Saran: dipindah ke perawat.*
4. **Siapa yang menentukan poli dan dokter**: perawat saja, atau pendaftaran juga boleh memilih poli? *Saran: perawat, sesuai dokumen. Pendaftaran boleh memilih poli secara opsional.*
5. **Edit rekam medis**: siapa yang boleh (dokter pemeriksa saja, semua dokter, atau admin)? Ada batas waktu? *Saran: dokter pemeriksa dan admin, tanpa batas waktu, semua tercatat di Audit Log, obat dikunci setelah lunas.*
6. **Biaya racik**: tarif tetap per racikan (diatur di Pengaturan) atau diisi dokter/apoteker per resep? Berapa tarif awalnya?
7. **Struk**: pilihan "hanya total" berlaku untuk semua pasien (pengaturan global), atau dipilih kasir setiap cetak? *Saran: default global, bisa diubah saat cetak.*
8. **Petugas penunjang**: hasil lab/rontgen diisi oleh petugas khusus (role baru) atau oleh perawat/dokter? Apakah poli penunjang perlu antrian sendiri di Display TV?
9. **Kedaluwarsa per batch**: satu obat bisa punya beberapa tanggal kedaluwarsa (batch berbeda). Sistem sekarang hanya menyimpan satu tanggal per obat. Apakah cukup begitu dulu? *Saran: cukup dulu. Sistem batch (FEFO) adalah pekerjaan besar dan bisa dijadikan fase lanjutan.*
10. **Urutan fase**: setuju dikerjakan Fase 1 → 2 → 3 → 4? Atau ada yang lebih mendesak? Fase 3 (struk) paling cepat dan bisa dikerjakan duluan.
