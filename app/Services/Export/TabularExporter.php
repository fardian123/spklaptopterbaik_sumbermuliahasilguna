<?php

namespace App\Services\Export;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Unduhan tabel sebagai CSV (titik koma, UTF-8 BOM, cocok untuk Excel regional Indonesia) atau XLSX. */
final class TabularExporter
{
    /**
     * @param  list<string>  $headers
     * @param  iterable<list<mixed>>  $rows
     * @param  array<string, list<list<mixed>>>|null  $notes  lembar tambahan XLSX: [judul => baris]
     */
    public function download(string $format, string $filename, array $headers, iterable $rows, ?array $notes = null): StreamedResponse
    {
        return $format === 'xlsx'
            ? $this->xlsx($filename, $headers, $rows, $notes)
            : $this->csv($filename, $headers, $rows);
    }

    private function csv(string $filename, array $headers, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $headers, ';', '"', '\\');
            foreach ($rows as $row) {
                fputcsv($out, array_map([CellSanitizer::class, 'forExport'], array_values($row)), ';', '"', '\\');
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function xlsx(string $filename, array $headers, iterable $rows, ?array $notes): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $rows, $notes) {
            $book = new Spreadsheet();
            $sheet = $book->getActiveSheet();
            $sheet->setTitle('Data');
            $this->fill($sheet, 1, $headers);

            $r = 2;
            foreach ($rows as $row) {
                $this->fill($sheet, $r++, array_values($row));
            }

            $last = Coordinate::stringFromColumnIndex(max(1, count($headers)));
            $sheet->getStyle("A1:{$last}1")->getFont()->setBold(true);
            $sheet->freezePane('A2');
            foreach (range(1, count($headers)) as $i) {
                $sheet->getColumnDimensionByColumn($i)->setAutoSize(true);
            }

            foreach ($notes ?? [] as $title => $noteRows) {
                $extra = $book->createSheet();
                $extra->setTitle($title);
                foreach (array_values($noteRows) as $i => $noteRow) {
                    $this->fill($extra, $i + 1, array_values($noteRow));
                }
                $extra->getColumnDimensionByColumn(1)->setAutoSize(true);
                $extra->getColumnDimensionByColumn(2)->setAutoSize(true);
            }
            $book->setActiveSheetIndex(0);

            IOFactory::createWriter($book, 'Xlsx')->save('php://output');
        }, $filename, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    /** Tipe sel ditetapkan eksplisit: teks tidak pernah dianggap formula atau angka (SKU "0123" tetap teks). */
    private function fill($sheet, int $row, array $values): void
    {
        foreach ($values as $i => $value) {
            if ($value === null || $value === '') {
                continue;
            }
            $cell = $sheet->getCell([$i + 1, $row]);
            if (is_int($value) || is_float($value)) {
                $cell->setValueExplicit($value, DataType::TYPE_NUMERIC);
            } else {
                $cell->setValueExplicit((string) $value, DataType::TYPE_STRING);
            }
        }
    }
}