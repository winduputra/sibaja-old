# Last Revision — Desember 2026

Dokumen ini mencatat seluruh perubahan yang dilakukan pada revisi Desember 2026.

---

## 1. Login page dinonaktifkan sementara (akses tanpa login)

**Tujuan:** Pengunjung dapat langsung mengakses menu SiBAJA tanpa harus login.

**Perubahan:**
- `app/Http/Controllers/FrontController.php`
  - Method `index()` tidak lagi menampilkan halaman login.
  - Jika belum ada session login, aplikasi otomatis melakukan login sebagai user default non-admin (user dengan `role_id != 1` dengan `id` terkecil, saat ini user `user` / id 2).
  - Setelah auto-login, pengunjung diarahkan ke halaman tujuan semula (`intended`) atau ke `/home`.
  - Jika tabel `users` sama sekali tidak berisi user, halaman login lama tetap ditampilkan sebagai fallback.

**Catatan penting:**
- Halaman login masih ada di kode (`resources/views/auth/login.blade.php`), hanya tidak lagi ditampilkan dari route `/`.
- Karena session selalu dibuat otomatis, tombol **Logout** saat ini praktis tidak berfungsi (setelah logout pengunjung langsung di-login kembali). Ini konsekuensi dari penonaktifan login dan bersifat sementara.
- Route `POST /` (proses login manual) tidak diubah dan tetap ada.

---

## 2. Menu Laporan Bulanan

### 2a. Tombol Unduh PDF & Unduh Excel

**Submenu yang mendapat tombol:** RUP, E-Kontrak, Pencatatan Swakelola, Pencatatan Non Tender, dan Katalog.

**Perubahan:**
- `routes/web.php`
  - Menambahkan route:
    - `GET /laporan-bulanan/{sheet}/export-pdf` → `laporan-bulanan.export-pdf`
    - `GET /laporan-bulanan/{sheet}/export-excel` → `laporan-bulanan.export-excel`
  - Filter `{sheet}` dibatasi ke: `rup`, `e-kontrak`, `pencatatan-swakelola`, `pencatatan-non-tender`, `katalog`.
- `app/Services/LaporanBulananExportService.php` **(baru)**
  - Menyusun data laporan dari kelima report service menjadi struktur tabel seragam (judul, subjudul, kolom, baris, total) untuk kebutuhan ekspor.
  - Menentukan nama file: `laporan-bulanan-{sheet}-{tahun}-{bulan}.{ext}`.
- `app/Http/Controllers/LaporanBulananController.php`
  - Menambahkan `exportPdf()` (menggunakan `barryvdh/laravel-dompdf`, A4 landscape).
  - Menambahkan `exportExcel()` (menggunakan `phpoffice/phpspreadsheet`, A4 landscape, header berwarna, format angka Rupiah dan persen).
  - Validasi filter `tahun`/`bulan` disatukan di helper `resolveFilters()` dan dipakai juga oleh `show()`.
- `resources/views/laporan-bulanan/export-pdf.blade.php` **(baru)**
  - Template PDF khusus (tanpa layout web) agar rapi saat dicetak.
- `resources/views/laporan-bulanan/show.blade.php`
  - Menambahkan tombol **Unduh PDF** dan **Unduh Excel** di samping filter, dengan parameter `tahun` dan `bulan` yang sedang aktif.
- `tests/Feature/LaporanBulananTest.php`
  - Test navigasi diperbarui menjadi 5 submenu dan memverifikasi keberadaan tombol/URL ekspor.

**Catatan:** Tombol hanya tampil pada submenu dinamis yang datanya tersedia (kelima submenu di atas).

### 2b. Submenu Loka Pasar dinonaktifkan sementara

**Alasan:** Laporan Loka Pasar masih error.

**Perubahan:**
- `resources/views/layouts/user.blade.php`
  - Entri `loka-pasar` dihapus dari daftar dropdown Laporan Bulanan (sekarang hanya 5 submenu).
- `routes/web.php`
  - `loka-pasar` dihapus dari pola `where('sheet', ...)` pada route laporan bulanan, sehingga URL `/laporan-bulanan/loka-pasar` sekarang menghasilkan **404**.
- Kode/service Loka Pasar tidak dihapus, sehingga dapat diaktifkan kembali nanti dengan mengembalikan entri pada nav dan pola route.

---

## 3. Perbaikan error `1406 Data too long for column`

**Masalah:** `docker exec -it <container> php artisan inaproc:sync-pencatatan-swakelola` gagal dengan pesan:
`String data, right truncated: 1406 Data too long for column ...`

**Penyebab:**
- Command tersebut menulis data ke tabel `swakelola_realisasi`.
- Beberapa kolom teks pada tabel tersebut masih bertipe `VARCHAR(255)`, sedangkan data dari API INAPROC bisa lebih panjang (mis. `dok_realisasi`, `no_realisasi`, `nama_pelaksana`, `nama_ppk`, `nama_satker`, `jenis_realisasi`).

**Solusi:**
- Menambahkan migration baru:
  `database/migrations/2026_12_07_000001_widen_swakelola_realisasi_text_columns.php`
- Migration mengubah kolom berikut menjadi `TEXT` (dan `ket_realisasi` menjadi `LONGTEXT`):
  - `jenis_realisasi`
  - `no_realisasi`
  - `dok_realisasi`
  - `nama_pelaksana`
  - `nama_satker`
  - `nama_ppk`
  - `ket_realisasi`
- Migration hanya berjalan pada driver MySQL dan jika tabel `swakelola_realisasi` ada, sehingga aman untuk environment lain.
- Mendukung rollback (`down()`) untuk mengembalikan tipe kolom semula.

**Langkah deploy di server (Docker):**
```bash
# sesuaikan "php" dengan nama container aplikasi di server
docker exec -it php php artisan migrate --force
docker exec -it php php artisan view:clear
docker exec -it php php artisan inaproc:sync-pencatatan-swakelola
```

> Migration **wajib** dijalankan sebelum menjalankan ulang sync, jika tidak error 1406 akan tetap muncul.

---

## 4. Verifikasi yang sudah dilakukan

- `php -l` pada seluruh file PHP baru/berubah: lolos.
- `php artisan route:list --path=laporan-bulanan`: 3 route terdaftar (show, export-pdf, export-excel).
- `php artisan migrate --force` (lokal): migration berhasil, kolom `swakelola_realisasi` terverifikasi sudah `TEXT`/`LONGTEXT`.
- Uji service ekspor untuk 5 sheet: jumlah kolom/baris konsisten (RUP 12 kolom, Katalog 7, E-Kontrak 19, Pencatatan 7).
- Uji HTTP ekspor untuk kelima submenu (PDF & Excel):
  - Semua endpoint status 200.
  - PDF valid (`%PDF`, A4 landscape, 1–2 halaman sesuai jumlah baris).
  - Excel valid (file XLSX, magic `PK`), judul/header/format angka Rupiah dan persen benar.
- Uji alur akses:
  - `GET /` → auto-login user id 2 → redirect `/home`.
  - `GET /laporan-bulanan/rup` → 200 tanpa login manual.
  - `GET /laporan-bulanan/loka-pasar` → 404.
- `php artisan test --filter=LaporanBulananTest`: 8 lulus, 4 gagal.
  - 4 kegagalan tersebut **sudah ada sebelum revisi ini** (test lama masih mengharapkan format workbook lama / key `range`, `available`, `priorPeriodLabel`), tidak berkaitan dengan perubahan revisi dan tidak diubah.
- `tests/Feature/ExampleTest.php` diperbarui: karena login dinonaktifkan, `GET /` sekarang diharapkan redirect ke `/home` dan user otomatis terautentikasi (sebelumnya mengharapkan status 200). Test ini lulus.

---

## 5. Daftar file yang berubah/baru

**Diubah:**
- `app/Http/Controllers/FrontController.php`
- `app/Http/Controllers/LaporanBulananController.php`
- `routes/web.php`
- `resources/views/layouts/user.blade.php`
- `resources/views/laporan-bulanan/show.blade.php`
- `tests/Feature/LaporanBulananTest.php`
- `tests/Feature/ExampleTest.php`

**Baru:**
- `app/Services/LaporanBulananExportService.php`
- `resources/views/laporan-bulanan/export-pdf.blade.php`
- `database/migrations/2026_12_07_000001_widen_swakelola_realisasi_text_columns.php`
- `Last_Revision.MD` (dokumen ini)
