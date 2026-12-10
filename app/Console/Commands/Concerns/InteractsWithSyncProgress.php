<?php

namespace App\Console\Commands\Concerns;

use App\Services\SyncProgressReporter;

trait InteractsWithSyncProgress
{
    protected function bootSyncProgress(?string $stage = null): SyncProgressReporter
    {
        $mode = $this->hasOption('progress') ? (string) $this->option('progress') : 'lines';
        $enabled = $mode !== 'quiet';

        $reporter = new SyncProgressReporter(
            $this->getOutput(),
            $stage ?: (string) $this->getName(),
            $enabled
        );

        app()->instance(SyncProgressReporter::class, $reporter);

        return $reporter;
    }
}
