<?php

namespace Tests\Unit\Services;

use App\Services\Concerns\SummarizesBulananRows;
use PHPUnit\Framework\TestCase;

class BulananReportSummaryTest extends TestCase
{
    public function test_summarize_rows_sums_amounts_and_recomputes_weighted_percentage(): void
    {
        // Given
        $report = $this->reportWithSummary();
        $rows = [
            [
                'planningBudget' => 1500.0,
                'priorAmount' => 300.0,
                'selectedAmount' => 700.0,
                'cumulativeAmount' => 1000.0,
            ],
            [
                'planningBudget' => 500.0,
                'priorAmount' => 200.0,
                'selectedAmount' => 100.0,
                'cumulativeAmount' => 300.0,
            ],
        ];

        // When
        $summary = $report->summary($rows);

        // Then
        $this->assertSame(2000.0, $summary['planningBudget']);
        $this->assertSame(500.0, $summary['priorAmount']);
        $this->assertSame(800.0, $summary['selectedAmount']);
        $this->assertSame(1300.0, $summary['cumulativeAmount']);
        $this->assertSame(65.0, $summary['percentage']);
    }

    public function test_summarize_rows_returns_zero_percentage_when_planning_is_zero(): void
    {
        // Given
        $report = $this->reportWithSummary();
        $rows = [
            [
                'planningBudget' => 0.0,
                'priorAmount' => 0.0,
                'selectedAmount' => 250.0,
                'cumulativeAmount' => 250.0,
            ],
        ];

        // When
        $summary = $report->summary($rows);

        // Then
        $this->assertSame(0.0, $summary['percentage']);
        $this->assertSame(250.0, $summary['cumulativeAmount']);
    }

    private function reportWithSummary(): object
    {
        return new class {
            use SummarizesBulananRows;

            public function summary(array $rows): array
            {
                return $this->summarizeRows($rows);
            }
        };
    }
}
