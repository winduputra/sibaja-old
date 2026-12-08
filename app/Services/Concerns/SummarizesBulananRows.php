<?php

namespace App\Services\Concerns;

trait SummarizesBulananRows
{
    /**
     * Build the footer totals for reports whose rows use the standard
     * planning/prior/selected/cumulative/percentage shape.
     *
     * @param  array<int, array<string, mixed>>  $rows
     * @return array{planningBudget: float, priorAmount: float, selectedAmount: float, cumulativeAmount: float, percentage: float}
     */
    protected function summarizeRows(array $rows): array
    {
        $planningBudget = 0.0;
        $priorAmount = 0.0;
        $selectedAmount = 0.0;
        $cumulativeAmount = 0.0;

        foreach ($rows as $row) {
            $planningBudget += (float) ($row['planningBudget'] ?? 0);
            $priorAmount += (float) ($row['priorAmount'] ?? 0);
            $selectedAmount += (float) ($row['selectedAmount'] ?? 0);
            $cumulativeAmount += (float) ($row['cumulativeAmount'] ?? 0);
        }

        return [
            'planningBudget' => $planningBudget,
            'priorAmount' => $priorAmount,
            'selectedAmount' => $selectedAmount,
            'cumulativeAmount' => $cumulativeAmount,
            'percentage' => $planningBudget > 0
                ? round(($cumulativeAmount / $planningBudget) * 100, 2)
                : 0.0,
        ];
    }
}
