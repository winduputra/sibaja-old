<?php

namespace App\Services;

use Symfony\Component\Console\Output\OutputInterface;

/**
 * Emits per-batch liveness lines for cursor-based API syncs.
 *
 * The INAPROC API does not expose a total item count, so this reporter
 * intentionally avoids percentages. Each line proves the sync is alive:
 * request start, response size/latency, and rows persisted.
 */
class SyncProgressReporter
{
    private $output;
    private $stage;
    private $enabled;
    private $startedAt;

    public function __construct(OutputInterface $output, string $stage, bool $enabled = true)
    {
        $this->output = $output;
        $this->stage = $stage;
        $this->enabled = $enabled;
        $this->startedAt = microtime(true);
    }

    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    public function stage(): string
    {
        return $this->stage;
    }

    public function requestStarted(int $batch, ?string $cursor): void
    {
        if (!$this->enabled) {
            return;
        }

        $cursorText = $cursor ? ' (cursor ' . $this->maskCursor($cursor) . ')' : '';

        $this->write("request batch #{$batch}{$cursorText} ...");
    }

    public function responseReceived(int $batch, int $items, int $totalItems, bool $hasMore, float $seconds): void
    {
        if (!$this->enabled) {
            return;
        }

        $line = sprintf(
            'batch #%d <- %s items in %ss (%s/s) | total %s | more=%s',
            $batch,
            $this->formatCount($items),
            $this->formatSeconds($seconds),
            $this->formatRate($items, $seconds),
            $this->formatCount($totalItems),
            $hasMore ? 'yes' : 'no'
        );

        $this->write($line);
    }

    public function batchProcessed(int $batch, int $items, int $totalItems, float $seconds): void
    {
        if (!$this->enabled) {
            return;
        }

        $line = sprintf(
            'batch #%d saved %s rows in %ss (%s rows/s) | total %s | elapsed %s',
            $batch,
            $this->formatCount($items),
            $this->formatSeconds($seconds),
            $this->formatRate($items, $seconds),
            $this->formatCount($totalItems),
            $this->formatElapsed()
        );

        $this->write($line);
    }

    private function write(string $message): void
    {
        $this->output->writeln(sprintf(
            '  [%s] %s: %s',
            date('H:i:s'),
            $this->stage,
            $message
        ));
    }

    private function maskCursor(string $cursor): string
    {
        if (strlen($cursor) <= 8) {
            return $cursor;
        }

        return substr($cursor, 0, 8) . '...';
    }

    private function formatCount(int $value): string
    {
        return number_format($value, 0, '.', ',');
    }

    private function formatSeconds(float $seconds): string
    {
        return number_format($seconds, 1, '.', '');
    }

    private function formatRate(int $items, float $seconds): string
    {
        return $seconds > 0
            ? $this->formatCount((int) round($items / $seconds))
            : '0';
    }

    private function formatElapsed(): string
    {
        $elapsed = (int) (microtime(true) - $this->startedAt);

        return sprintf(
            '%02d:%02d:%02d',
            intdiv($elapsed, 3600),
            intdiv($elapsed % 3600, 60),
            $elapsed % 60
        );
    }
}
