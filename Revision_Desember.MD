# Changelog Revisi Desember 2026

Ringkasan perubahan, terbaru di paling atas.

---

## Progress sync `update:all`
- Setiap batch penarikan API menampilkan baris progres: request dimulai, jumlah item + kecepatan respons, lalu jumlah baris diproses + total & elapsed.
- Tanpa persentase (API tidak menyediakan total), sehingga tidak ada angka palsu; progres membuktikan sync benar-benar berjalan atau stuck.
- Opsi `--progress=lines` (default) atau `--progress=quiet` untuk mematikan baris progres.
- Output command anak (`inaproc:sync-*`) sekarang ikut tampil di `update:all`; sebelumnya tertelan.
- File utama: `UpdateAllCommand`, `InaprocinaproApiClient`, `SyncProgressReporter`, trait `InteractsWithSyncProgress`, command sync RUP/Tender/Non-Tender/Pencatatan Swakelola/E-Katalog.

## Rekapitulasi Nasional jadi submenu Laporan Bulanan
- Menu Rekapitulasi Nasional dipindah ke dropdown Laporan Bulanan, tepat di bawah Katalog.
- Route, controller, dan halaman tidak berubah.

## Baris TOTAL pada tabel laporan
- Katalog, Pencatatan Non Tender, dan Pencatatan Swakelola kini memiliki baris TOTAL, sama seperti RUP dan E-Kontrak.
- Berlaku di tampilan web, unduhan PDF, dan Excel.

## Tombol Unduh PDF & Excel
- Submenu RUP, E-Kontrak, Pencatatan Swakelola, Pencatatan Non Tender, dan Katalog memiliki tombol **Unduh PDF** dan **Unduh Excel** sesuai filter tahun/bulan.

## Loka Pasar dinonaktifkan sementara
- Submenu dan route Loka Pasar dimatikan (URL menghasilkan 404) karena laporan masih error.
- Kode tetap ada sehingga mudah diaktifkan kembali.

## Login dinonaktifkan sementara
- Pengunjung langsung diarahkan ke aplikasi tanpa login (otomatis memakai user default non-admin).
- Konsekuensi: tombol Logout praktis tidak berfungsi selama mode ini aktif.

## Perbaikan error 1406 Data too long
- Kolom teks pada tabel `swakelola_realisasi` dilebarkan menjadi `TEXT`/`LONGTEXT` lewat migration baru.
- Deploy: jalankan `docker exec -it sibaja-app php artisan migrate --force` sebelum sync ulang.
