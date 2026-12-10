<?php

namespace App\Console\Commands;

use App\Console\Commands\Concerns\DestructiveApiImportRefresh;
use App\Console\Commands\Concerns\InteractsWithSyncProgress;
use App\Models\Satker;
use App\Models\Penyedia;
use App\Models\RupHistoryKajiUlang;
use App\Models\Swakelola;
use App\Services\InaprocinaproApiClient;
use App\Transformers\RupTransformer;
use Illuminate\Console\Command;
use RuntimeException;

class RupSyncCommand extends Command
{
    use DestructiveApiImportRefresh;
    use InteractsWithSyncProgress;

    protected $signature = 'inaproc:sync-rup {--type=all} {--tahun=2026} {--all-years} {--dry-run} {--limit=0} {--progress=lines}';
    protected $description = 'Sync RUP (Master Satker, Paket Penyedia, Paket Swakelola, History Kaji Ulang) from INAPROC API';

    protected $synced = 0;
    protected $errors = 0;
    protected $skipped = 0;
    protected $dryRun = false;
    protected $limit = 0;
    protected $tahun = '2026';

    public function handle()
    {
        $this->bootSyncProgress('RUP');
        $this->dryRun = $this->option('dry-run');
        $this->limit = (int) $this->option('limit');
        $type = $this->option('type');
        $allYears = $this->option('all-years');

        // Determine which tahun(s) to sync for penyedia/swakelola
        $tahunList = [];
        if ($allYears) {
            // Get supported years from config for penyedia
            $config = config('api.inaproc.endpoints');
            $supportedYears = $config['rup_paket_penyedia']['supported_years'] ?? [2026];
            $tahunList = $supportedYears;
            $this->info("Syncing all supported years: " . implode(', ', $tahunList));
        } else {
            $this->tahun = $this->option('tahun') ?? '2026';
            $tahunList = [$this->tahun];
        }

        $this->synced = 0;
        $this->errors = 0;
        $this->skipped = 0;

        try {
            if (!$this->dryRun) {
                $this->truncateTargets($this->getRefreshTargets($type));
            }

            // Master Satker is always 2026
            if (\in_array($type, ['all', 'satker'])) {
                $this->info("\n╔═══════════════════════════════════════════╗");
                $this->info("║ Syncing RUP Master Satker (2026 only)");
                $this->info("╚═══════════════════════════════════════════╝");
                $this->syncMasterSatker();
            }

            // Penyedia dan Swakelola loop through years
            foreach ($tahunList as $tahun) {
                $this->tahun = (string)$tahun;

                if (\in_array($type, ['all', 'penyedia'])) {
                    $this->info("\n╔═══════════════════════════════════════════╗");
                    $this->info("║ Syncing RUP Paket Penyedia for Year: {$tahun}");
                    $this->info("╚═══════════════════════════════════════════╝");
                    $this->syncPaketPenyedia();
                }

                if (\in_array($type, ['all', 'swakelola'])) {
                    $this->info("\n╔═══════════════════════════════════════════╗");
                    $this->info("║ Syncing RUP Paket Swakelola for Year: {$tahun}");
                    $this->info("╚═══════════════════════════════════════════╝");
                    $this->syncPaketSwakelola();
                }

                if (\in_array($type, ['all', 'history', 'history-kaji-ulang'])) {
                    $this->info("\n╔═══════════════════════════════════════════╗");
                    $this->info("║ Syncing RUP History Kaji Ulang for Year: {$tahun}");
                    $this->info("╚═══════════════════════════════════════════╝");
                    $this->syncHistoryKajiUlang();
                }
            }

            $this->info("\n╔═══════════════════════════════════════════╗");
            $this->info("║ RUP Sync Completed!");
            $this->info("╚═══════════════════════════════════════════╝");
            $this->line("Total synced: {$this->synced}");
            $this->line("Total errors: {$this->errors}");
            $this->line("Total skipped: {$this->skipped}");

            if ($this->errors > 0) {
                throw new RuntimeException("Sinkronisasi RUP selesai dengan {$this->errors} kesalahan. Silakan coba lagi.");
            }

            if ($this->shouldPruneSatkers($type)) {
                $prunedSatkers = $this->pruneSatkersWithoutActivePackages();
                $this->info("Satker without active RUP packages removed: {$prunedSatkers}");
            }

            if ($this->dryRun) {
                $this->warn("Dry run mode - no data was saved");
            }

            return Command::SUCCESS;

        } catch (\Throwable $throwable) {
            return $this->reportDestructiveImportFailure($throwable, 'inaproc:sync-rup');
        }
    }

    protected function shouldPruneSatkers(string $type): bool
    {
        return $type === 'all'
            && !$this->dryRun
            && $this->limit === 0
            && $this->errors === 0;
    }

    protected function pruneSatkersWithoutActivePackages(): int
    {
        return Satker::query()
            ->where('tahun_anggaran', '2026')
            ->whereNotExists(function ($query): void {
                $query->selectRaw('1')
                    ->from('penyedias')
                    ->whereColumn('penyedias.kd_satker', 'satkers.kd_satker')
                    ->where('penyedias.status_aktif_rup', true)
                    ->where('penyedias.status_umumkan_rup', 'Terumumkan');
            })
            ->whereNotExists(function ($query): void {
                $query->selectRaw('1')
                    ->from('swakelolas')
                    ->whereColumn('swakelolas.kd_satker', 'satkers.kd_satker')
                    ->where('swakelolas.status_aktif_rup', true)
                    ->where('swakelolas.status_umumkan_rup', 'Terumumkan');
            })
            ->delete();
    }

    /**
     * @return array<int, class-string<\Illuminate\Database\Eloquent\Model>>
     */
    protected function getRefreshTargets(string $type): array
    {
        if ($type === 'all') {
            return [Satker::class, Penyedia::class, Swakelola::class, RupHistoryKajiUlang::class];
        }

        if ($type === 'satker') {
            return [Satker::class];
        }

        if ($type === 'penyedia') {
            return [Penyedia::class];
        }

        if ($type === 'swakelola') {
            return [Swakelola::class];
        }

        if ($type === 'history' || $type === 'history-kaji-ulang') {
            return [RupHistoryKajiUlang::class];
        }

        return [];
    }

    protected function syncMasterSatker(): void
    {
        $this->line("\n> Syncing Master Satker...");
        $apiClient = new \App\Services\InaprocinaproApiClient();
        $endpoint = 'rup/master-satker';

        $itemCount = 0;
        $localSynced = 0;

        $apiClient->paginate($endpoint, ['kode_klpd' => 'D264', 'tahun' => '2026', 'limit' => 1000],
            function ($batch) use (&$itemCount, &$localSynced) {
                foreach ($batch as $item) {
                    if ($this->limit > 0 && $itemCount >= $this->limit) {
                        return;
                    }

                    try {
                        // Check skip condition: tahun_aktif must include 2026
                        $tahunAktif = $item['tahun_aktif'] ?? [];
                        if (!\is_array($tahunAktif)) {
                            $tahunAktif = \explode(',', $tahunAktif);
                        }

                        if (!\in_array(2026, \array_map('intval', $tahunAktif))) {
                            $this->skipped++;
                            continue;
                        }

                        $transformed = RupTransformer::masterSatker($item);

                        if (!$this->dryRun) {
                            Satker::updateOrCreate(
                                ['kd_satker' => $transformed['kd_satker']],
                                $transformed
                            );
                        }

                        $localSynced++;
                        $itemCount++;

                        if ($localSynced % 50 === 0) {
                            $this->info("  Processed: $localSynced master satker");
                        }

                    } catch (\Exception $e) {
                        $this->error("  Error: " . $e->getMessage());
                        $this->errors++;
                    }
                }
            }
        );

        $this->info("  ✓ Master Satker synced: $localSynced");
        $this->synced += $localSynced;
    }

    protected function syncPaketPenyedia(): void
    {
        $this->line("\n> Syncing Paket Penyedia...");
        $apiClient = new \App\Services\InaprocinaproApiClient();
        $endpoint = 'rup/paket-penyedia-terumumkan';
        $tahun = $this->tahun;

        $itemCount = 0;
        $localSynced = 0;

        $apiClient->paginate($endpoint,
            ['kode_klpd' => 'D264', 'tahun' => $tahun, 'limit' => 1000],
            function ($batch) use (&$itemCount, &$localSynced, $tahun) {
                foreach ($batch as $item) {
                    if ($this->limit > 0 && $itemCount >= $this->limit) {
                        return;
                    }

                    try {
                        // Validate filters
                        if (!($item['status_aktif_rup'] ?? false) || ($item['status_umumkan_rup'] ?? '') !== 'Terumumkan') {
                            $this->skipped++;
                            continue;
                        }

                        $transformed = RupTransformer::paketPenyedia($item, $tahun);

                        if (!$this->dryRun) {
                            Penyedia::updateOrCreate(
                                ['kd_rup' => $transformed['kd_rup']],
                                $transformed
                            );
                        }

                        $localSynced++;
                        $itemCount++;

                        if ($localSynced % 50 === 0) {
                            $this->info("  Processed: $localSynced paket penyedia");
                        }

                    } catch (\Exception $e) {
                        $this->error("  Error: " . $e->getMessage());
                        $this->errors++;
                    }
                }
            }
        );

        $this->info("  ✓ Paket Penyedia synced: $localSynced");
        $this->synced += $localSynced;
    }

    protected function syncPaketSwakelola(): void
    {
        $this->line("\n> Syncing Paket Swakelola...");
        $apiClient = new \App\Services\InaprocinaproApiClient();
        $endpoint = 'rup/paket-swakelola-terumumkan';
        $tahun = $this->tahun;

        $itemCount = 0;
        $localSynced = 0;

        $apiClient->paginate($endpoint,
            ['kode_klpd' => 'D264', 'tahun' => $tahun, 'limit' => 1000],
            function ($batch) use (&$itemCount, &$localSynced, $tahun) {
                foreach ($batch as $item) {
                    if ($this->limit > 0 && $itemCount >= $this->limit) {
                        return;
                    }

                    try {
                        // Validate filters
                        if (!($item['status_aktif_rup'] ?? false) || ($item['status_umumkan_rup'] ?? '') !== 'Terumumkan') {
                            $this->skipped++;
                            continue;
                        }

                        $transformed = RupTransformer::paketSwakelola($item, $tahun);

                        if (!$this->dryRun) {
                            \App\Models\Swakelola::updateOrCreate(
                                ['kd_rup' => $transformed['kd_rup'], 'tahun_anggaran' => $tahun],
                                $transformed
                            );
                        }

                        $localSynced++;
                        $itemCount++;

                        if ($localSynced % 50 === 0) {
                            $this->info("  Processed: $localSynced paket swakelola");
                        }

                    } catch (\Exception $e) {
                        $this->error("  Error: " . $e->getMessage());
                        $this->errors++;
                    }
                }
            }
        );

        $this->info("  ✓ Paket Swakelola synced: $localSynced");
        $this->synced += $localSynced;
    }

    protected function syncHistoryKajiUlang(): void
    {
        $apiClient = new \App\Services\InaprocinaproApiClient();
        $endpoint = 'rup/history-kaji-ulang';
        $tahun = $this->tahun;
        $jenisPaketList = config('api.inaproc.endpoints.rup_history_kaji_ulang.jenis_paket', ['PENYEDIA ', 'SWAKELOLA']);

        foreach ($jenisPaketList as $jenisPaket) {
            $this->line("\n> Syncing History Kaji Ulang " . trim($jenisPaket) . "...");

            $itemCount = 0;
            $localSynced = 0;

            $apiClient->paginate($endpoint,
                ['kode_klpd' => 'D264', 'tahun' => $tahun, 'jenis_paket' => $jenisPaket, 'limit' => 1000],
                function ($batch) use (&$itemCount, &$localSynced, $tahun) {
                    foreach ($batch as $item) {
                        if ($this->limit > 0 && $itemCount >= $this->limit) {
                            return;
                        }

                        try {
                            $transformed = RupTransformer::historyKajiUlang($item, $tahun);

                            if (!$this->dryRun) {
                                RupHistoryKajiUlang::updateOrCreate(
                                    ['payload_hash' => $transformed['payload_hash']],
                                    $transformed
                                );
                            }

                            $localSynced++;
                            $itemCount++;

                            if ($localSynced % 50 === 0) {
                                $this->info("  Processed: $localSynced history kaji ulang");
                            }

                        } catch (\Exception $e) {
                            $this->error("  Error: " . $e->getMessage());
                            $this->errors++;
                        }
                    }
                }
            );

            $this->info("  ✓ History Kaji Ulang " . trim($jenisPaket) . " synced: $localSynced");
            $this->synced += $localSynced;
        }
    }
}
