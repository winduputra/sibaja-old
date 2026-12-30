<?php

namespace App\Transformers;

/**
 * Field mapping untuk endpoint dashboard realisasi INAPROC v1:
 * - dashboard/realisasi-rup/table  (status realisasi per kode RUP)
 * - dashboard/realisasi/table      (status paket per kode paket)
 */
class RealisasiTransformer
{
    public static function rup(array $item, $fallbackYear = null): array
    {
        return [
            'kode_rup' => (int) ($item['kode_rup'] ?? 0),
            'tahun_anggaran' => (string) ($item['tahun_anggaran'] ?? ($fallbackYear ?? date('Y'))),
            'kode_realisasi' => self::strOrNull($item['kode_realisasi'] ?? null),
            'status_rup' => self::strOrNull($item['status_rup'] ?? null),
            'tahapan_pengadaan' => self::strOrNull($item['tahapan_pengadaan'] ?? null),
            'metode_pengadaan' => self::strOrNull($item['metode_pengadaan'] ?? null),
            'jenis_pengadaan' => self::strOrNull($item['jenis_pengadaan'] ?? null),
            'nama_paket' => self::strOrNull($item['nama_paket'] ?? null),
            'nama_satuan_kerja' => self::strOrNull($item['nama_satuan_kerja'] ?? null),
            'nama_instansi' => self::strOrNull($item['nama_instansi'] ?? null),
            'sumber_dana' => self::strOrNull($item['sumber_dana'] ?? null),
            'nilai_pagu_perencanaan' => (float) ($item['nilai_pagu_perencanaan'] ?? 0),
            'nilai_realisasi' => (float) ($item['nilai_realisasi'] ?? 0),
            'atensi' => self::strOrNull($item['atensi'] ?? null),
        ];
    }

    public static function paket(array $item, $fallbackYear = null): array
    {
        return [
            'kode_paket' => (string) ($item['kode_paket'] ?? ''),
            'kode_rup' => isset($item['kode_rup']) && $item['kode_rup'] !== '' ? (int) $item['kode_rup'] : null,
            'tahun_anggaran' => (int) ($item['tahun_anggaran'] ?? ($fallbackYear ?? date('Y'))),
            'nama_paket' => self::strOrNull($item['nama_paket'] ?? null),
            'nama_satuan_kerja' => self::strOrNull($item['nama_satuan_kerja'] ?? null),
            'nama_penyedia' => self::strOrNull($item['nama_penyedia'] ?? null),
            'status_paket' => self::strOrNull($item['status_paket'] ?? null),
            'tahapan_pengadaan' => self::strOrNull($item['tahapan_pengadaan'] ?? null),
            'metode_pengadaan' => self::strOrNull($item['metode_pengadaan'] ?? null),
            'jenis_pengadaan' => self::strOrNull($item['jenis_pengadaan'] ?? null),
            'sumber_dana' => self::strOrNull($item['sumber_dana'] ?? null),
            'sumber_transaksi' => self::strOrNull($item['sumber_transaksi'] ?? null),
            'nilai_pagu' => (float) ($item['nilai_pagu'] ?? 0),
            'total_nilai' => (float) ($item['total_nilai'] ?? 0),
            'nilai_pdn' => (float) ($item['nilai_pdn'] ?? 0),
            'nilai_umk' => (float) ($item['nilai_umk'] ?? 0),
            'is_tahun_jamak' => self::strOrNull($item['is_tahun_jamak'] ?? null),
            'informasi_tahun_jamak' => self::strOrNull($item['informasi_tahun_jamak'] ?? null),
        ];
    }

    protected static function strOrNull($value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return \is_array($value) ? \json_encode($value) : (string) $value;
    }
}
