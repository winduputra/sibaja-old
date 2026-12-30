<?php

namespace App\Services;

use App\Models\RealisasiPaket;
use App\Models\RealisasiRup;
use App\Models\RupPaketPenyedia;

/**
 * Ringkasan RUP metode Tender per satker vs realisasinya.
 *
 * Sumber data:
 * - rup_paket_penyedias   : daftar RUP + metode (rup/paket-penyedia)
 * - realisasi_rups       : status realisasi per kode RUP (dashboard/realisasi-rup/table)
 * - realisasi_pakets     : status paket per kode paket (dashboard/realisasi/table)
 */
class TenderRupRealisasiSummary
{
    public const METODE_TENDER = 'Tender';

    /** status_rup yang dianggap sudah terealisasi */
    public const REALIZED_STATUSES = ['RUP Terealisasikan', 'RUP Terealisasikan (Multiple RUP)'];

    /** status_paket yang dianggap selesai (uppercase) */
    public const SELESAI_STATUS_PAKET = [
        'PAKET SELESAI',
        'KONTRAK SELESAI',
        'COMPLETED',
        'TENDER SUDAH SELESAI',
        'PAYMENT OUTSIDE SYSTEM',
        'VERIFIKASI PENYELESAIAN PAKET',
        'MELAKUKAN PENGIRIMAN DAN PENERIMAAN',
    ];

    public const FIELDS = ['rup_tender', 'rup_terealisasi', 'realisasi_selesai', 'realisasi_berlangsung', 'rup_belum'];

    /**
     * @return array<string, array<string, int>> key: nama satker lowercase-trimmed
     */
    public function perSatker($tahun): array
    {
        $rup = RupPaketPenyedia::query()
            ->where('tahun_anggaran', (string) $tahun)
            ->where('metode_pengadaan', self::METODE_TENDER)
            ->where('status_aktif_rup', true)
            ->where('status_delete_rup', false)
            ->get(['kd_rup', 'nama_satker']);

        $kdRups = $rup->pluck('kd_rup')->all();

        $realisasi = RealisasiRup::query()
            ->whereIn('kode_rup', $kdRups)
            ->get(['kode_rup', 'status_rup', 'tahapan_pengadaan'])
            ->keyBy('kode_rup');

        $paketStatus = RealisasiPaket::query()
            ->whereIn('kode_rup', $kdRups)
            ->get(['kode_rup', 'status_paket'])
            ->groupBy('kode_rup');

        $rows = [];

        foreach ($rup as $r) {
            $key = self::normalizeName($r->nama_satker);

            if (!isset($rows[$key])) {
                $rows[$key] = \array_fill_keys(self::FIELDS, 0);
            }

            $rows[$key]['rup_tender']++;

            $real = $realisasi->get($r->kd_rup);

            if ($real && \in_array($real->status_rup, self::REALIZED_STATUSES, true)) {
                $rows[$key]['rup_terealisasi']++;

                $statuses = \collect($paketStatus->get($r->kd_rup, []))
                    ->pluck('status_paket')
                    ->filter();

                if ($statuses->isEmpty()) {
                    // fallback: pakai tahapan pengadaan
                    $selesai = $real->tahapan_pengadaan === 'Serah Terima';
                } else {
                    $selesai = $statuses->contains(
                        fn ($s) => \in_array(\strtoupper((string) $s), self::SELESAI_STATUS_PAKET, true)
                    );
                }

                $rows[$key][$selesai ? 'realisasi_selesai' : 'realisasi_berlangsung']++;
            } else {
                $rows[$key]['rup_belum']++;
            }
        }

        return $rows;
    }

    public static function normalizeName(?string $name): string
    {
        return \mb_strtolower(\trim((string) $name));
    }
}
