<?php

namespace App\Services;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Csv;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Excel / CSV export using PhpSpreadsheet.
 */
class ExcelExporter
{
    public function build(string $title, array $headers, iterable $rows): Spreadsheet
    {
        $book = new Spreadsheet;
        $sheet = $book->getActiveSheet();
        $sheet->setTitle(mb_substr(preg_replace('/[\\\\\/\?\*\[\]:]/', '', $title), 0, 31) ?: 'Report');
        $sheet->fromArray($headers, null, 'A1');
        $r = 2;
        foreach ($rows as $row) {
            // Prefix values that look like formulas to prevent CSV/Excel formula injection
            $row = array_map(fn ($v) => is_string($v) && preg_match('/^[=+\-@]/', $v) ? "'".$v : $v, array_values((array) $row));
            $sheet->fromArray($row, null, 'A'.$r++);
        }
        $last = $sheet->getHighestColumn();
        $sheet->getStyle("A1:{$last}1")->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle("A1:{$last}1")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('1F4E79');
        $sheet->freezePane('A2');
        foreach (range(1, count($headers)) as $i) {
            $sheet->getColumnDimensionByColumn($i)->setAutoSize(true);
        }

        return $book;
    }

    public function download(string $filename, string $title, array $headers, iterable $rows, string $format = 'xlsx'): StreamedResponse
    {
        $book = $this->build($title, $headers, $rows);
        $format = $format === 'csv' ? 'csv' : 'xlsx';
        $writer = $format === 'csv' ? new Csv($book) : new Xlsx($book);

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename.'.'.$format, [
            'Content-Type' => $format === 'csv' ? 'text/csv' : 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /** Save to a local (private) path and return the storage-relative path. */
    public function save(string $relativePath, string $title, array $headers, iterable $rows): string
    {
        $full = storage_path('app/private/'.$relativePath);
        @mkdir(dirname($full), 0775, true);
        (new Xlsx($this->build($title, $headers, $rows)))->save($full);

        return $relativePath;
    }
}
