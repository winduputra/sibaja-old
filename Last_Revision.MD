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

### 2c. Baris TOTAL pada tabel Katalog, Pencatatan Non Tender, dan Pencatatan Swakelola

**Tujuan:** Menampilkan baris jumlah (TOTAL) seperti pada submenu RUP dan E-Kontrak.

**Perubahan:**
- `app/Services/Concerns/SummarizesBulananRows.php` **(baru)**
  - Trait yang menjumlahkan `planningBudget`, `priorAmount`, `selectedAmount`, `cumulativeAmount`, lalu menghitung ulang persentase kumulatif (tertimbang, 2 desimal).
- `app/Services/KatalogBulananReportService.php`
- `app/Services/PencatatanNonTenderBulananReportService.php`
- `app/Services/PencatatanSwakelolaBulananReportService.php`
  - Menambahkan key `summary` pada hasil `report()`.
- `resources/views/laporan-bulanan/show.blade.php`
  - Menambahkan `<tfoot>` TOTAL pada tabel Katalog dan tabel Pencatatan (Non Tender & Swakelola).
- `app/Services/LaporanBulananExportService.php`
  - Ekspor PDF/Excel ikut menampilkan baris TOTAL; sebelumnya Katalog diekspor tanpa total.
- `tests/Unit/Services/BulananReportSummaryTest.php` **(baru)**
  - Menguji penjumlahan dan perhitungan persentase, termasuk kasus pagu 0.
- `tests/Feature/LaporanBulananTest.php`
  - Mock laporan Katalog dilengkapi `summary`; menambahkan verifikasi `<tfoot>`/TOTAL.

**Verifikasi data (periode Agustus 2026):**
- Katalog: total pagu Rp997.256.825.135,00; kumulatif Rp259.349.802.043,00; 26,01%.
- Pencatatan Non Tender: total pagu Rp3.288.336.000,00; kumulatif Rp107.676.043,00; 3,27%.
- Pencatatan Swakelola: total pagu Rp802.748.108.503,00; kumulatif Rp897.930.498,00; 0,11%.

### 2d. Menu Rekapitulasi Nasional dipindah ke submenu Laporan Bulanan

**Tujuan:** Rekapitulasi Nasional diakses dari dropdown Laporan Bulanan, tepat di bawah Katalog.

**Perubahan:**
- `resources/views/layouts/user.blade.php`
  - Item nav utama "Rekapitulasi Nasional" dihapus.
  - Menambahkan item "Rekapitulasi Nasional" di dropdown Laporan Bulanan setelah daftar submenu (posisi tepat di bawah Katalog), mengarah ke `route('rekapitulasi-nasional')`.
  - Status aktif dropdown sekarang juga menyala saat berada di halaman Rekapitulasi Nasional.
- `tests/Feature/LaporanBulananTest.php`
  - Menambahkan verifikasi bahwa link Rekapitulasi Nasional berada setelah Katalog di dropdown.

**Catatan:** Route, controller, dan halaman Rekapitulasi Nasional tidak berubah; hanya lokasi menunya.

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
# cek apakah migration sudah tercatat (harus muncul "widen_swakelola_realisasi_text_columns")
docker exec -it sibaja-app php artisan migrate:status | grep widen_swakelola

docker exec -it sibaja-app php artisan migrate --force
docker exec -it sibaja-app php artisan view:clear
docker exec -it sibaja-app php artisan inaproc:sync-pencatatan-swakelola --tahun=2026 --type=all
```

Verifikasi tipe kolom setelah migrate (harus `text` / `longtext`):
```bash
docker exec -it sibaja-app php artisan tinker --execute="dump(DB::select(\"SHOW COLUMNS FROM swakelola_realisasi WHERE Field IN ('dok_realisasi','no_realisasi','jenis_realisasi','nama_pelaksana','nama_satker','nama_ppk','ket_realisasi')\"));"
```

> Migration **wajib** dijalankan sebelum menjalankan ulang sync. Jika error
> `1406 Data too long for column 'dok_realisasi'` masih muncul, artinya file
> migration belum ikut ter-deploy atau `php artisan migrate` belum dijalankan
> di container yang memakai database tersebut (cek dengan `migrate:status`).

**Hotfix manual (jika migration belum bisa dijalankan):**
```sql
ALTER TABLE swakelola_realisasi
  MODIFY dok_realisasi TEXT NULL,
  MODIFY jenis_realisasi TEXT NULL,
  MODIFY no_realisasi TEXT NULL,
  MODIFY nama_pelaksana TEXT NULL,
  MODIFY nama_satker TEXT NULL,
  MODIFY nama_ppk TEXT NULL,
  MODIFY ket_realisasi LONGTEXT NULL;
```
Setelah hotfix manual, tetap jalankan `php artisan migrate --force` agar status
migration tercatat (migration bersifat idempotent untuk `ALTER ... MODIFY`).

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
- Uji baris TOTAL Katalog, Pencatatan Non Tender, dan Pencatatan Swakelola:
  - Ketiga halaman status 200 dan menampilkan `<tfoot>` TOTAL.
  - Nilai total sama dengan penjumlahan seluruh baris (dicek langsung dari report service).
- Uji navigasi Rekapitulasi Nasional: link tampil di dropdown Laporan Bulanan setelah Katalog; test nav lulus (1 passed).
- `php artisan test --filter=BulananReportSummaryTest`: 2 lulus.
- `php artisan test --filter=LaporanBulananTest`: 8 lulus, 4 gagal.
  - 4 kegagalan tersebut **sudah ada sebelum revisi ini** (test lama masih mengharapkan format workbook lama / key `range`, `available`, `priorPeriodLabel`), tidak berkaitan dengan perubahan revisi dan tidak diubah.
- `tests/Feature/ExampleTest.php` diperbarui: karena login dinonaktifkan, `GET /` sekarang diharapkan redirect ke `/home` dan user otomatis terautentikasi (sebelumnya mengharapkan status 200). Test ini lulus.

---

## 5. Daftar file yang berubah/baru

**Diubah:**
- `app/Http/Controllers/FrontController.php`
- `app/Http/Controllers/LaporanBulananController.php`
- `app/Services/KatalogBulananReportService.php`
- `app/Services/PencatatanNonTenderBulananReportService.php`
- `app/Services/PencatatanSwakelolaBulananReportService.php`
- `app/Services/LaporanBulananExportService.php`
- `routes/web.php`
- `resources/views/layouts/user.blade.php`
- `resources/views/laporan-bulanan/show.blade.php`
- `tests/Feature/LaporanBulananTest.php`
- `tests/Feature/ExampleTest.php`

**Baru:**
- `app/Services/Concerns/SummarizesBulananRows.php`
- `app/Services/LaporanBulananExportService.php`
- `resources/views/laporan-bulanan/export-pdf.blade.php`
- `database/migrations/2026_12_07_000001_widen_swakelola_realisasi_text_columns.php`
- `tests/Unit/Services/BulananReportSummaryTest.php`
- `Last_Revision.MD` (dokumen ini)
