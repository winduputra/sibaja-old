# API Mapping — Revisi Menu Realisasi > Tender (SIBAJA)

**Tujuan**: menambah informasi pada tabel Realisasi Tender per satker:
jumlah paket RUP dengan metode **Tender**, berapa yang **terealisasi**, dari realisasi berapa
**selesai** vs **berlangsung**, dan berapa paket yang **belum terealisasi**.

Sumber: Portal Pengembang Inaproc (`https://data.inaproc.id/portal/apis`), 78 endpoint `/api/v1`.
KLPD: `D264` (Provinsi Lampung). Token: Bearer (di `.env`).

---

## 1. Endpoint yang dibutuhkan

### A. `GET /api/v1/rup/paket-penyedia`  (sumber daftar RUP + metode)

- Param: `kode_klpd=D264`, `tahun=2026`, `limit=1000` (cursor pagination).
- Field kunci: `kd_rup`, `kd_satker`, `kd_satker_str`, `nama_satker`, `metode_pengadaan`,
  `jenis_pengadaan`, `pagu`, `status_aktif_rup`, `status_umumkan_rup`, `nama_paket`.
- Dipakai untuk: filter lokal `metode_pengadaan` berawalan `Tender`
  (`Tender`, `Tender Cepat`, `Tender Internasional`, `Tender Keadaan Darurat`).
- Catatan: SIBAJA saat ini hanya mengambil varian `rup/paket-penyedia-terumumkan`.
  `paket-penyedia` (semua status) adalah supersetnya.

### B. `GET /api/v1/dashboard/realisasi-rup/table`  (status realisasi per RUP)

- Param: `tahun=2026`, `instansi=D264` (+ opsional `satker`, `metode_pengadaan`,
  `status_rup`, `tahapan_pengadaan`, `sumber_dana`, `limit`, `cursor`).
- Field kunci: `kode_rup`, `kode_realisasi`, `status_rup`, `tahapan_pengadaan`,
  `metode_pengadaan`, `jenis_pengadaan`, `nilai_pagu_perencanaan`, `nilai_realisasi`,
  `nama_satuan_kerja`, `atensi`, `sumber_dana`.
- Nilai `status_rup` (dari `filters/status-rup`):
  `RUP Terealisasikan`, `RUP Belum Terealisasikan`, `RUP Tidak Aktif`,
  `Multiple RUP`, `RUP Terealisasikan (Multiple RUP)`.
- Nilai `tahapan_pengadaan` (dari `filters/tahapan-pengadaan`):
  `RUP`, `Pemilihan Berlangsung`, `Pemilihan Selesai`, `Kontrak`, `Serah Terima`.
- Join ke A memakai `kode_rup`.

### C. (Opsional, untuk status paket lebih presisi) `GET /api/v1/dashboard/realisasi/table`

- Param sama (`tahun`, `instansi`, filter `metode_pengadaan`, `status_paket`, dst).
- Field kunci: `kode_rup`, `kode_paket`, `status_paket`, `tahapan_pengadaan`,
  `nilai_pagu`, `total_nilai`, `nama_penyedia`, `sumber_transaksi`.
- Nilai `status_paket`: `BERLANGSUNG`, `KONTRAK SEDANG BERJALAN`, `PAKET SELESAI`,
  `KONTRAK SELESAI`, `COMPLETED`, `TENDER SUDAH SELESAI`, `ON PROCESS`, `ON ADDENDUM`,
  `ADENDUM KONTRAK`, `ESIGN IN PROGRESS`, `PROSES KONTRAK PPK`, `PAYMENT OUTSIDE SYSTEM`,
  `VERIFIKASI PENYELESAIAN PAKET`, `MELAKUKAN PENGIRIMAN DAN PENERIMAAN`.
- Usulan klasifikasi:
  - **Selesai**: `PAKET SELESAI`, `KONTRAK SELESAI`, `COMPLETED`, `TENDER SUDAH SELESAI`,
    `PAYMENT OUTSIDE SYSTEM`, `VERIFIKASI PENYELESAIAN PAKET`,
    `MELAKUKAN PENGIRIMAN DAN PENERIMAAN`.
  - **Berlangsung**: sisanya.

### D. Drill-down detail per paket (sudah sebagian di-sync SIBAJA)

- `tender/pengumuman` (`kd_rup`, `kd_tender`, `status_tender`), `tender/tender-ekontrak(-kontrak)`,
  `tender/tender-selesai(-nilai)`.

---

## 2. Bukti data (2026, D264) — hasil uji 2026-12-30

Sumber: `rup/paket-penyedia` (12.730 baris) join `dashboard/realisasi-rup/table` (8.008 baris) by `kd_rup`.

- RUP metode Tender: **195**
- Terealisasi: **74** (cocok 100% dengan filter `metode_pengadaan=Tender` di tabel realisasi)
- Belum terealisasi: **121**
- Dari 74 realisasi (tahapan): `Kontrak` 68, `Pemilihan Selesai` 4, `Serah Terima` 2
  → **selesai 2, berlangsung 72** (versi tahapan; versi `status_paket` butuh endpoint C).

Per satker (total | terealisasi | selesai | berlangsung | belum):

- Dinas Bina Marga dan Bina Konstruksi: 140 | 56 | 1 | 55 | 84
- Dinas Perumahan, Kawasan Permukiman dan Cipta Karya: 37 | 14 | 1 | 13 | 23
- RSUD dr. Abdul Moeloek: 14 | 2 | 0 | 2 | 12
- Dinas Pengelolaan Sumber Daya Air: 2 | 1 | 0 | 1 | 1
- Sekretariat DPRD: 1 | 0 | 0 | 0 | 1
- Biro Kesejahteraan Rakyat: 1 | 1 | 0 | 1 | 0

Distribusi metode RUP 2026: E-Purchasing 7.154, Pengadaan Langsung 3.657, Dikecualikan 231,
Seleksi 213, Tender 195, Penunjukan Langsung 112, null 1.168.

---

## 3. Catatan desain

1. **`metode_pengadaan` di tabel realisasi kosong untuk RUP yang belum terealisasi**
   (contoh baris pertama: status belum, metode `""`). Karena itu "belum terealisasi dengan
   metode Tender" **wajib** dihitung dari sisi RUP (endpoint A), bukan dari endpoint B saja.
2. `dashboard/realisasi-rup/table` hanya memberi `nama_satuan_kerja` (tanpa `kd_satker`);
   identitas satker diambil dari sisi RUP (`kd_satker`, `nama_satker`).
3. `metode_pengadaan` punya beberapa varian Tender; konfirmasi apakah `Seleksi`
   (213 paket, jasa konsultansi) ikut keluarga tender yang dipantau.
4. Rate limit: 1.000 req/menit, 5.000 req/jam; full sync A+B ≈ 22 request.
5. Pagination pakai cursor (`meta.cursor`, `meta.has_more`), bukan page number.
6. `meta.last_update_date` bisa dipakai untuk menampilkan "data per tanggal".

## 4. Rencana implementasi (usulan)

1. Tambah endpoint A + B (dan C bila disetujui klasifikasi status paket) ke `config/api.php`.
2. Migration baru: `rup_paket_penyedia` (atau perluas `penyedias`) + `realisasi_rup`.
3. Sync command (`inaproc:sync-rup-realisasi`) + jadwal harian setelah sync RUP.
4. Query agregat per satker (SQL join `kd_rup`), lalu tambahkan kolom ke tabel
   Realisasi > Tender yang sudah ada: `RUP Tender`, `Terealisasi`, `Selesai`,
   `Berlangsung`, `Belum Terealisasi`, plus filter OPD.
5. Tahap berikutnya: rule engine monitoring RUP tidak wajar (nama paket vs metode).

## 5. Status implementasi (2026-12-30)

Sudah diimplementasikan di SIBAJA (belum di-commit):

- `config/api.php`: endpoint `rup_paket_penyedia_all`, `dashboard_realisasi_rup`, `dashboard_realisasi`.
- Migration: `rup_paket_penyedias`, `realisasi_rups`, `realisasi_pakets` (+ widening kolom `kode_realisasi`, `nama_penyedia`).
- Model: `RupPaketPenyedia`, `RealisasiRup`, `RealisasiPaket`; transformer `RealisasiTransformer` + `RupTransformer::paketPenyediaAll`.
- Command `inaproc:sync-rup-realisasi` (`--type=rup|realisasi-rup|realisasi-paket|all`), jadwal harian 03:40.
- Service `TenderRupRealisasiSummary` (join `kd_rup`, klasifikasi `status_paket`): kolom baru di halaman & PDF Realisasi Tender.
- Perbaikan `InaprocinaproApiClient`: GET pakai query string tanpa header Content-Type (endpoint dashboard menolak JSON body kosong).
- Hasil sync 2026: 12.730 RUP penyedia, 8.008 realisasi RUP, 7.253 paket, 0 error.
- Hasil agregat 2026 (RUP Tender aktif): 106 RUP, 74 terealisasi (6 selesai / 68 berlangsung), 32 belum.

