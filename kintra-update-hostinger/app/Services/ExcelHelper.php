<?php

namespace App\Services;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExcelHelper
{
    /**
     * Parse an uploaded XLSX or CSV file to an array of rows
     */
    public static function readFileToArray(string $filePath): array
    {
        $spreadsheet = IOFactory::load($filePath);
        $worksheet = $spreadsheet->getActiveSheet();
        $rows = [];

        foreach ($worksheet->getRowIterator() as $row) {
            $cellIterator = $row->getCellIterator();
            $cellIterator->setIterateOnlyExistingCells(false);
            $cells = [];
            foreach ($cellIterator as $cell) {
                $cells[] = trim((string) $cell->getValue());
            }
            // Ignore completely empty rows
            if (!empty(array_filter($cells))) {
                $rows[] = $cells;
            }
        }

        return $rows;
    }

    /**
     * Generate and download an XLSX template or report
     */
    public static function downloadXlsx(string $filename, array $headers, array $data, string $sheetTitle = 'Sheet 1'): StreamedResponse
    {
        @ini_set('max_execution_time', '300');
        @ini_set('memory_limit', '512M');
        if (function_exists('set_time_limit')) {
            @set_time_limit(300);
        }

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(substr($sheetTitle, 0, 30));

        // Set default row height
        $sheet->getDefaultRowDimension()->setRowHeight(20);

        // Write Headers in one shot
        $sheet->fromArray([$headers], null, 'A1', true);

        // Style Header Row (Modern pastel blue background, bold, centered)
        $lastColLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($headers));
        $headerRange = "A1:{$lastColLetter}1";

        $sheet->getStyle($headerRange)->getFont()->setBold(true)->getColor()->setRGB('1E3A8A'); // Dark Blue text
        $sheet->getStyle($headerRange)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('DBEAFE'); // Soft Pastel Blue (Tailwind blue-100)
        $sheet->getStyle($headerRange)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getRowDimension(1)->setRowHeight(28);

        // Write Data Rows using bulk fromArray (significantly faster and memory efficient)
        if (!empty($data)) {
            $sheet->fromArray($data, null, 'A2', true);

            // Explicitly preserve long numeric strings (like 18-digit NIP) or phone numbers starting with '0' as text
            foreach ($data as $rowIdx => $row) {
                $rowNum = $rowIdx + 2;
                foreach (array_values($row) as $colIdx => $val) {
                    if (is_string($val) && ((strlen($val) >= 12 && ctype_digit($val)) || (strlen($val) > 1 && $val[0] === '0' && ctype_digit($val)))) {
                        $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIdx + 1);
                        $sheet->getCell("{$colLetter}{$rowNum}")->setValueExplicit($val, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                    }
                }
            }
        }

        // Apply borders to table
        $totalRows = max(1, count($data) + 1);
        $dataRange = "A1:{$lastColLetter}{$totalRows}";
        $sheet->getStyle($dataRange)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('CBD5E1');

        // Fast column width calculation instead of slow font-metric setAutoSize(true)
        $colWidths = [];
        foreach ($headers as $colIdx => $header) {
            $colWidths[$colIdx] = mb_strlen((string) $header);
        }

        $sampleRows = array_slice($data, 0, 100);
        foreach ($sampleRows as $row) {
            foreach (array_values($row) as $colIdx => $val) {
                $len = mb_strlen((string) $val);
                if (isset($colWidths[$colIdx])) {
                    if ($len > $colWidths[$colIdx]) {
                        $colWidths[$colIdx] = $len;
                    }
                } else {
                    $colWidths[$colIdx] = $len;
                }
            }
        }

        for ($i = 1; $i <= count($headers); $i++) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i);
            $width = isset($colWidths[$i - 1]) ? max(12, min(50, $colWidths[$i - 1] + 3)) : 15;
            $sheet->getColumnDimension($colLetter)->setWidth($width);
        }

        $writer = new Xlsx($spreadsheet);
        $writer->setPreCalculateFormulas(false);

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    /**
     * Generate and download a UTF-8 CSV report
     */
    public static function downloadCsv(string $filename, array $headers, array $data): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $data) {
            $handle = fopen('php://output', 'w');
            // UTF-8 BOM for proper Excel compatibility
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, $headers);
            foreach ($data as $row) {
                fputcsv($handle, array_values($row));
            }
            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'max-age=0',
        ]);
    }
}
