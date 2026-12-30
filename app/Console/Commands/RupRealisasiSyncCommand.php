<?php

namespace App\Console\Commands;

use App\Console\Commands\Concerns\DestructiveApiImportRefresh;
use App\Models\RealisasiPaket;
use App\Models\RealisasiRup;
use App\Models\RupPaketPenyedia;
use App\Services\InaprocinaproApiClient;
use App\Transformers\RealisasiTransformer;
use App\Transformers\RupTransformer;
use Illuminate\Console\Command;
use RuntimeException;

class RupRealisasiSyncCommand extends Command
{
    use DestructiveApiImportRefresh;

    protected $signature = 'inaproc:sync-rup-realisasi {--tahun=2026} {--type=all} {--dry-run} {--limit=0}';
    protected $description = 'Sync RUP penyedia (semua status), realisasi RUP, dan realisasi paket dari INAPROC API v1';

    protected $synced = 0;
    protected $errors = 0;
    protected $skipped = 0;
    protected $dryRun = false;
    protected $limit = 0;
    protected $tahun = '2026';

    public function handle()
    {
        $this->dryRun = (bool) $this->option('dry-run');
        $this->limit = (int) $this->option('limit');
        $this->tahun = (string) $this->option('tahun');
        $type = $this->option('type');

        $this->info('=== INAPROC RUP & REALISASI Sync ===');
        $this->line("Tahun: {$this->tahun} | Type: {$type} | Dry run: " . ($this->dryRun ? 'Yes' : 'No'));

        try {
            if (!$this->dryRun) {
                $this->truncateTargets($this->getRefreshTargets($type));
            }

            if (\in_array($type, ['all', 'rup'], true)) {
                $this->syncRupPenyedia();
            }

            if (\in_array($type, ['all', 'realisasi-rup'], true)) {
                $this->syncRealisasiRup();
            }

            if (\in_array($type, ['all', 'realisasi-paket'], true)) {
                $this->syncRealisasiPaket();
            }

            $this->info('Sync completed!');
            $this->line("Total synced: {$this->synced}");
            $this->line("Total errors: {$this->errors}");

            if ($this->dryRun) {
                $this->warn('Dry run mode - no data was saved to database');
            }

            if ($this->errors > 0) {
                throw new RuntimeException("Sinkronisasi selesai dengan {$this->errors} kesalahan.");
            }

            return Command::SUCCESS;
        } catch (\Throwable $throwable) {
            return $this->reportDestructiveImportFailure($throwable, 'inaproc:sync-rup-realisasi');
        }
    }

    /**
     * @return array<int, class-string<\Illuminate\Database\Eloquent\Model>>
     */
    protected function getRefreshTargets(string $type): array
    {
        return match ($type) {
            'rup' => [RupPaketPenyedia::class],
            'realisasi-rup' => [RealisasiRup::class],
            'realisasi-paket' => [RealisasiPaket::class],
            default => [RupPaketPenyedia::class, RealisasiRup::class, RealisasiPaket::class],
        };
    }

    protected function syncRupPenyedia(): void
    {
        $this->syncEndpoint(
            'rup/paket-penyedia',
            ['kode_klpd' => 'D264', 'tahun' => $this->tahun, 'limit' => 1000],
            RupPaketPenyedia::class,
            fn (array $item) => RupTransformer::paketPenyediaAll($item, $this->tahun),
            'RUP Paket Penyedia (semua status)'
        );
    }

    protected function syncRealisasiRup(): void
    {
        $this->syncEndpoint(
            'dashboard/realisasi-rup/table',
            ['instansi' => 'D264', 'tahun' => $this->tahun, 'limit' => 1000],
            RealisasiRup::class,
            fn (array $item) => RealisasiTransformer::rup($item, $this->tahun),
            'Dashboard Realisasi RUP'
        );
    }

    protected function syncRealisasiPaket(): void
    {
        $this->syncEndpoint(
            'dashboard/realisasi/table',
            ['instansi' => 'D264', 'tahun' => $this->tahun, 'limit' => 1000],
            RealisasiPaket::class,
            fn (array $item) => RealisasiTransformer::paket($item, $this->tahun),
            'Dashboard Realisasi Paket'
        );
    }

    protected function syncEndpoint(string $endpoint, array $params, string $model, callable $transform, string $label): void
    {
        $this->line("\n> Syncing {$label}...");

        $apiClient = new InaprocinaproApiClient();
        $itemCount = 0;
        $localSynced = 0;

        $apiClient->paginate($endpoint, $params, function ($batch) use ($model, $transform, &$itemCount, &$localSynced) {
            foreach ($batch as $item) {
                if ($this->limit > 0 && $itemCount >= $this->limit) {
                    return;
                }

                try {
                    $transformed = $transform($item);

                    $uniqueValue = $transformed['kode_rup'] ?? $transformed['kode_paket'] ?? $transformed['kd_rup'] ?? null;
                    if ($uniqueValue === null || $uniqueValue === '' || $uniqueValue === 0) {
                        $this->skipped++;
                        continue;
                    }

                    if (!$this->dryRun) {
                        $model::updateOrCreate(
                            \array_intersect_key($transformed, \array_flip(['kd_rup', 'kode_rup', 'kode_paket'])),
                            $transformed
                        );
                    }

                    $localSynced++;
                    $itemCount++;
                } catch (\Throwable $e) {
                    $this->errors++;
                    $this->error("  Error: " . $e->getMessage());
                }
            }
        });

        $this->info("  ✓ {$label} synced: {$localSynced}");
        $this->synced += $localSynced;
    }
}
