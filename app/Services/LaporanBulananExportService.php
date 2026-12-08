<?php

namespace App\Services;

use Illuminate\Support\Str;

class LaporanBulananExportService
{
    private const E_KONTRAK_MILESTONES = [
        'sppbj' => 'SPPBJ',
        'kontrak' => 'Kontrak',
        'spmkSpp' => 'SPMK/SPP',
        'bap' => 'BAP',
        'bast' => 'BAST',
    ];

    public function __construct(
        private LaporanBulananWorkbookService $workbookService,
        private KatalogBulananReportService $katalogService,
        private EKontrakTenderBulananReportService $eKontrakTenderService,
        private PencatatanNonTenderBulananReportService $pencatatanNonTenderService,
        private PencatatanSwakelolaBulananReportService $pencatatanSwakelolaService,
        private RupBulananReportService $rupService
    ) {
    }

    /**
     * Normalize a monthly report sheet into a flat table that can be rendered
     * to both PDF and Excel without duplicating column definitions.
     */
    public function table(string $sheet, int $tahun, string $bulan): array
    {
        return match ($sheet) {
            'rup' => $this->rupTable($tahun, $bulan),
            'katalog' => $this->katalogTable($tahun, $bulan),
            'e-kontrak' => $this->eKontrakTable($tahun, $bulan),
            'pencatatan-non-tender' => $this->pencatatanTable(
                $this->pencatatanNonTenderService->report($tahun, $bulan)
            ),
            'pencatatan-swakelola' => $this->pencatatanTable(
                $this->pencatatanSwakelolaService->report($tahun, $bulan)
            ),
            default => $this->workbookTable($sheet, $tahun, $bulan),
        };
    }

    public function filename(array $table, string $extension): string
    {
        $slug = Str::slug($table['sheetSlug'] ?? $table['title']);

        return sprintf(
            'laporan-bulanan-%s-%s-%s.%s',
            $slug,
            $table['tahun'],
            Str::slug($table['bulan']),
            $extension
        );
    }

    private function rupTable(int $tahun, string $bulan): array
    {
        $report = $this->rupService->report($tahun, $bulan);
        $summary = $report['summary'];

        return $this->buildTable(
            $report,
            [
                ['label' => 'No', 'type' => 'integer'],
                ['label' => 'Satuan Kerja', 'type' => 'text'],
                ['label' => 'Belanja Pengadaan', 'type' => 'money'],
                ['label' => 'Paket Penyedia', 'type' => 'integer'],
                ['label' => 'Pagu Penyedia', 'type' => 'money'],
                ['label' => 'Persentase Penyedia', 'type' => 'percent'],
                ['label' => 'Paket Swakelola', 'type' => 'integer'],
                ['label' => 'Pagu Swakelola', 'type' => 'money'],
                ['label' => 'Persentase Swakelola', 'type' => 'percent'],
                ['label' => 'Total Paket', 'type' => 'integer'],
                ['label' => 'Total Pagu', 'type' => 'money'],
                ['label' => 'Persentase Total', 'type' => 'percent'],
            ],
            array_map(fn (array $row): array => [
                $row['number'],
                $row['organizationName'],
                $row['procurementBudget'],
                $row['providerPackageCount'],
                $row['providerBudget'],
                $row['providerPercentage'],
                $row['selfManagedPackageCount'],
                $row['selfManagedBudget'],
                $row['selfManagedPercentage'],
                $row['totalPackageCount'],
                $row['totalBudget'],
                $row['totalPercentage'],
            ], $report['rows']),
            [
                '',
                'TOTAL',
                $summary['procurementBudget'],
                $summary['providerPackageCount'],
                $summary['providerBudget'],
                $summary['providerPercentage'],
                $summary['selfManagedPackageCount'],
                $summary['selfManagedBudget'],
                $summary['selfManagedPercentage'],
                $summary['totalPackageCount'],
                $summary['totalBudget'],
                $summary['totalPercentage'],
            ]
        );
    }

    private function katalogTable(int $tahun, string $bulan): array
    {
        $report = $this->katalogService->report($tahun, $bulan);
        $summary = $report['summary'];

        return $this->buildTable(
            $report,
            [
                ['label' => 'No', 'type' => 'integer'],
                ['label' => 'Perangkat Daerah', 'type' => 'text'],
                ['label' => 'Pagu Perencanaan E-Purchasing', 'type' => 'money'],
                ['label' => 'Nilai Transaksi ' . $report['priorPeriodLabel'], 'type' => 'money'],
                ['label' => 'Nilai Transaksi ' . $report['selectedPeriodLabel'], 'type' => 'money'],
                ['label' => 'Nilai Transaksi Kumulatif s.d ' . $report['selectedPeriodLabel'], 'type' => 'money'],
                ['label' => 'Persentase Kumulatif / Pagu Perencanaan', 'type' => 'percent'],
            ],
            array_map(fn (array $row): array => [
                $row['number'],
                $row['organizationName'],
                $row['planningBudget'],
                $row['priorAmount'],
                $row['selectedAmount'],
                $row['cumulativeAmount'],
                $row['percentage'],
            ], $report['rows']),
            [
                '',
                'TOTAL',
                $summary['planningBudget'],
                $summary['priorAmount'],
                $summary['selectedAmount'],
                $summary['cumulativeAmount'],
                $summary['percentage'],
            ]
        );
    }

    private function eKontrakTable(int $tahun, string $bulan): array
    {
        $report = $this->eKontrakTenderService->report($tahun, $bulan);
        $periods = [
            'prior' => $report['priorPeriodLabel'],
            'selected' => $report['selectedPeriodLabel'],
            'cumulative' => 'Kumulatif s.d ' . $report['selectedPeriodLabel'],
        ];

        $columns = [
            ['label' => 'No', 'type' => 'integer'],
            ['label' => 'Perangkat Daerah', 'type' => 'text'],
            ['label' => 'Paket Perencanaan', 'type' => 'integer'],
            ['label' => 'Jumlah Paket Terealisasi', 'type' => 'integer'],
        ];

        $totals = [
            '',
            'TOTAL',
            $report['summary']['planningPackages'],
            $report['summary']['realizedPackages'],
        ];

        foreach ($periods as $period => $periodLabel) {
            foreach (self::E_KONTRAK_MILESTONES as $milestone => $milestoneLabel) {
                $columns[] = ['label' => $milestoneLabel . ' (' . $periodLabel . ')', 'type' => 'integer'];
            }

            foreach (array_keys(self::E_KONTRAK_MILESTONES) as $milestone) {
                $totals[] = $report['summary'][$period][$milestone];
            }
        }

        $rows = array_map(function (array $row) use ($periods): array {
            $values = [
                $row['number'],
                $row['organizationName'],
                $row['planningPackages'],
                $row['realizedPackages'],
            ];

            foreach (array_keys($periods) as $period) {
                foreach (array_keys(self::E_KONTRAK_MILESTONES) as $milestone) {
                    $values[] = $row[$period][$milestone];
                }
            }

            return $values;
        }, $report['rows']);

        return $this->buildTable($report, $columns, $rows, $totals);
    }

    private function pencatatanTable(array $report): array
    {
        $summary = $report['summary'];

        return $this->buildTable(
            $report,
            [
                ['label' => 'No', 'type' => 'integer'],
                ['label' => 'Perangkat Daerah', 'type' => 'text'],
                ['label' => 'Perencanaan', 'type' => 'money'],
                ['label' => $report['priorPeriodLabel'], 'type' => 'money'],
                ['label' => $report['selectedPeriodLabel'], 'type' => 'money'],
                ['label' => 'Kumulatif Nilai', 'type' => 'money'],
                ['label' => 'Kumulatif Prosentase', 'type' => 'percent'],
            ],
            array_map(fn (array $row): array => [
                $row['number'],
                $row['organizationName'],
                $row['planningBudget'],
                $row['priorAmount'],
                $row['selectedAmount'],
                $row['cumulativeAmount'],
                $row['percentage'],
            ], $report['rows']),
            [
                '',
                'TOTAL',
                $summary['planningBudget'],
                $summary['priorAmount'],
                $summary['selectedAmount'],
                $summary['cumulativeAmount'],
                $summary['percentage'],
            ]
        );
    }

    private function workbookTable(string $sheet, int $tahun, string $bulan): array
    {
        $report = $this->workbookService->project($sheet, $tahun, $bulan);

        $columns = array_map(fn (array $column): array => [
            'label' => (string) ($column['label'] ?? ''),
            'type' => 'text',
        ], $report['columns'] ?? []);

        $rows = array_map(function (array $row): array {
            return array_map(
                fn (array $cell): string => (string) ($cell['formattedValue'] ?? ''),
                $row['cells'] ?? []
            );
        }, $report['rows'] ?? []);

        return $this->buildTable($report, $columns, $rows, null);
    }

    private function buildTable(array $report, array $columns, array $rows, ?array $totals): array
    {
        $priorLabel = $report['priorPeriodLabel'] ?? null;
        $subtitle = 'Periode: ' . ($report['selectedPeriodLabel'] ?? ($report['bulan'] . ' ' . $report['tahun']));

        if ($priorLabel) {
            $subtitle .= ' | Kumulatif: ' . $priorLabel;
        }

        return [
            'title' => 'Laporan Bulanan ' . $report['sheetTitle'],
            'sheetSlug' => $report['sheetSlug'],
            'tahun' => (int) $report['tahun'],
            'bulan' => (string) $report['bulan'],
            'subtitle' => $subtitle,
            'columns' => $columns,
            'rows' => $rows,
            'totals' => $totals,
        ];
    }
}
