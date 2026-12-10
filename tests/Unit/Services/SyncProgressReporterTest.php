<?php

namespace Tests\Unit\Services;

use App\Services\SyncProgressReporter;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Output\BufferedOutput;

class SyncProgressReporterTest extends TestCase
{
    public function test_it_emits_request_response_and_processed_lines(): void
    {
        $output = new BufferedOutput();
        $reporter = new SyncProgressReporter($output, 'Katalog');

        $reporter->requestStarted(2, 'abcdef1234567890');
        $reporter->responseReceived(2, 1000, 2000, true, 1.4);
        $reporter->batchProcessed(2, 1000, 2000, 8.3);

        $text = $output->fetch();

        $this->assertStringContainsString('Katalog: request batch #2 (cursor abcdef12...)', $text);
        $this->assertStringContainsString('batch #2 <- 1,000 items in 1.4s (714/s) | total 2,000 | more=yes', $text);
        $this->assertStringContainsString('batch #2 saved 1,000 rows in 8.3s', $text);
        $this->assertStringContainsString('| total 2,000 | elapsed ', $text);
    }

    public function test_it_omits_cursor_when_not_provided(): void
    {
        $output = new BufferedOutput();
        $reporter = new SyncProgressReporter($output, 'RUP');

        $reporter->requestStarted(1, null);

        $text = $output->fetch();

        $this->assertStringContainsString('RUP: request batch #1 ...', $text);
        $this->assertStringNotContainsString('cursor', $text);
    }

    public function test_it_stays_silent_when_disabled(): void
    {
        $output = new BufferedOutput();
        $reporter = new SyncProgressReporter($output, 'Katalog', false);

        $reporter->requestStarted(1, null);
        $reporter->responseReceived(1, 10, 10, false, 0.5);
        $reporter->batchProcessed(1, 10, 10, 0.2);

        $this->assertFalse($reporter->isEnabled());
        $this->assertSame('', $output->fetch());
    }
}
