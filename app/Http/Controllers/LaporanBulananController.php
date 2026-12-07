<?php

namespace App\Http\Controllers;

use App\Services\EKontrakTenderBulananReportService;
use App\Services\KatalogBulananReportService;
use App\Services\LaporanBulananExportService;
use App\Services\LaporanBulananWorkbookService;
use App\Services\PencatatanNonTenderBulananReportService;
use App\Services\PencatatanSwakelolaBulananReportService;
use App\Services\RupBulananReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class LaporanBulananController extends Controller
{
    public function show(
        Request $request,
        string $sheet,
        LaporanBulananWorkbookService $workbookService,
        KatalogBulananReportService $katalogService,
        EKontrakTenderBulananReportService $eKontrakTenderService,
        PencatatanNonTenderBulananReportService $pencatatanNonTenderService,
        PencatatanSwakelolaBulananReportService $pencatatanSwakelolaService,
        RupBulananReportService $rupService
    ) {
        [$tahun, $bulan] = $this->resolveFilters($request);

        $isDynamicRup = $sheet === 'rup';
        $isDynamicKatalog = $sheet === 'katalog';
        $isDynamicEKontrak = $sheet === 'e-kontrak';
        $isDynamicPencatatanNonTender = $sheet === 'pencatatan-non-tender';
        $isDynamicPencatatanSwakelola = $sheet === 'pencatatan-swakelola';

        if ($isDynamicRup) {
            $report = $rupService->report($tahun, $bulan);
        } elseif ($isDynamicKatalog) {
            $report = $katalogService->report($tahun, $bulan);
        } elseif ($isDynamicEKontrak) {
            $report = $eKontrakTenderService->report($tahun, $bulan);
        } elseif ($isDynamicPencatatanNonTender) {
            $report = $pencatatanNonTenderService->report($tahun, $bulan);
        } elseif ($isDynamicPencatatanSwakelola) {
            $report = $pencatatanSwakelolaService->report($tahun, $bulan);
        } else {
            $report = $workbookService->project($sheet, $tahun, $bulan);
        }

        return view('laporan-bulanan.show', [
            'report' => $report,
            'isDynamicRup' => $isDynamicRup,
            'isDynamicKatalog' => $isDynamicKatalog,
            'isDynamicEKontrak' => $isDynamicEKontrak,
            'isDynamicPencatatanNonTender' => $isDynamicPencatatanNonTender,
            'isDynamicPencatatanSwakelola' => $isDynamicPencatatanSwakelola,
            'filters' => [
                'tahun' => $tahun,
                'bulan' => $bulan,
                'months' => LaporanBulananWorkbookService::months(),
            ],
        ]);
    }

    public function exportPdf(Request $request, string $sheet, LaporanBulananExportService $exportService)
    {
        [$tahun, $bulan] = $this->resolveFilters($request);

        $table = $exportService->table($sheet, $tahun, $bulan);
        $filename = $exportService->filename($table, 'pdf');

        return Pdf::loadView('laporan-bulanan.export-pdf', [
            'table' => $table,
        ])
            ->setPaper('a4', 'landscape')
            ->download($filename);
    }

    public function exportExcel(Request $request, string $sheet, LaporanBulananExportService $exportService)
    {
        [$tahun, $bulan] = $this->resolveFilters($request);

        $table = $exportService->table($sheet, $tahun, $bulan);
        $filename = $exportService->filename($table, 'xlsx');

        $spreadsheet = new Spreadsheet();
        $worksheet = $spreadsheet->getActiveSheet();
        $worksheet->setTitle(mb_substr($table['title'], 0, 31));

        $this->writeWorksheet($worksheet, $table);

        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer, $spreadsheet): void {
            $writer->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function resolveFilters(Request $request): array
    {
        $validated = $request->validate([
            'tahun' => ['nullable', 'regex:/^\d{4}$/', 'integer', 'between:2000,2099'],
            'bulan' => ['nullable', 'in:' . implode(',', LaporanBulananWorkbookService::months())],
        ]);

        $tahun = isset($validated['tahun']) ? (int) $validated['tahun'] : 2026;
        $bulan = isset($validated['bulan']) ? $validated['bulan'] : 'Agustus';

        return [$tahun, $bulan];
    }

    private function writeWorksheet(Worksheet $worksheet, array $table): void
    {
        $columnCount = count($table['columns']);
        $lastColumn = Coordinate::stringFromColumnIndex(max($columnCount, 1));

        $worksheet->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);
        $worksheet->getPageSetup()->setFitToWidth(1);
        $worksheet->getPageSetup()->setFitToHeight(0);
        $worksheet->freezePane('A5');

        $worksheet->setCellValue('A1', $table['title']);
        $worksheet->mergeCells('A1:' . $lastColumn . '1');
        $worksheet->setCellValue('A2', $table['subtitle']);
        $worksheet->mergeCells('A2:' . $lastColumn . '2');

        foreach ($table['columns'] as $index => $column) {
            $worksheet->setCellValue(
                Coordinate::stringFromColumnIndex($index + 1) . '4',
                $column['label']
            );
        }

        $rowNumber = 5;
        foreach ($table['rows'] as $row) {
            $this->writeRow($worksheet, $rowNumber, $row, $table['columns']);
            $rowNumber++;
        }

        $totalsWritten = false;
        if ($table['totals'] !== null) {
            $this->writeRow($worksheet, $rowNumber, $table['totals'], $table['columns']);
            $totalsWritten = true;
        }

        $lastDataRow = $totalsWritten ? $rowNumber : max(4, $rowNumber - 1);

        $this->styleWorksheet($worksheet, $lastDataRow, $table['columns']);
    }

    private function writeRow(Worksheet $worksheet, int $rowNumber, array $values, array $columns): void
    {
        foreach ($columns as $index => $column) {
            $coordinate = Coordinate::stringFromColumnIndex($index + 1) . $rowNumber;
            $value = $values[$index] ?? null;

            if ($column['type'] === 'text') {
                $worksheet->setCellValueExplicit($coordinate, (string) $value, DataType::TYPE_STRING);
                continue;
            }

            if ($column['type'] === 'integer') {
                $worksheet->setCellValueExplicit($coordinate, (string) (int) $value, DataType::TYPE_NUMERIC);
                continue;
            }

            $worksheet->setCellValue($coordinate, (float) $value);
        }
    }

    private function styleWorksheet(Worksheet $worksheet, int $lastRow, array $columns): void
    {
        $columnCount = count($columns);
        $lastColumn = Coordinate::stringFromColumnIndex(max($columnCount, 1));

        $worksheet->getStyle('A1:' . $lastColumn . '1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $worksheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
        $worksheet->getStyle('A2:' . $lastColumn . '2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $headerRange = 'A4:' . $lastColumn . '4';
        $worksheet->getStyle($headerRange)->getFont()->setBold(true);
        $worksheet->getStyle($headerRange)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $worksheet->getStyle($headerRange)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $worksheet->getStyle($headerRange)->getAlignment()->setWrapText(true);
        $worksheet->getStyle($headerRange)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('D9E8FB');

        $tableRange = 'A4:' . $lastColumn . $lastRow;
        $worksheet->getStyle($tableRange)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

        $formats = [
            'money' => '#,##0.00',
            'percent' => '0.00"%"',
            'integer' => '#,##0',
        ];

        foreach ($columns as $index => $column) {
            $format = $formats[$column['type']] ?? null;
            if ($format === null || $lastRow < 5) {
                continue;
            }

            $columnLetter = Coordinate::stringFromColumnIndex($index + 1);
            $range = $columnLetter . '5:' . $columnLetter . $lastRow;
            $worksheet->getStyle($range)->getNumberFormat()->setFormatCode($format);
            $worksheet->getStyle($range)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        }

        $worksheet->getColumnDimension('A')->setWidth(6);
        for ($index = 2; $index <= $columnCount; $index++) {
            $worksheet->getColumnDimension(Coordinate::stringFromColumnIndex($index))->setWidth(18);
        }

        $firstCell = $worksheet->getCell('A' . $lastRow)->getValue();
        if ($lastRow >= 5 && ($firstCell === null || $firstCell === '')) {
            $worksheet->getStyle('A' . $lastRow . ':' . $lastColumn . $lastRow)->getFont()->setBold(true);
        }
    }
}
