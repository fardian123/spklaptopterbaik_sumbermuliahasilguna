<?php

namespace App\Services\Import;

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\Csv;
use Throwable;

/** Membaca CSV/XLSX menjadi daftar rekaman [field => teks]. Baris header dicari pada 10 baris pertama. */
class SpreadsheetReader
{
    public const MAX_ROWS = 1000;

    /** @return list<array{line:int,data:array<string,?string>}> */
    public function records(string $path, string $extension): array
    {
        if (! is_file($path)) {
            throw new ImportFileException('Berkas tidak ditemukan. Unggah ulang berkas Anda.');
        }

        try {
            $reader = $extension === 'csv' ? $this->csvReader($path) : IOFactory::createReader('Xlsx');
            $reader->setReadDataOnly(true);
            $rows = $reader->load($path)->getSheet(0)->toArray(null, false, false, false);
        } catch (Throwable) {
            throw new ImportFileException('Berkas tidak bisa dibaca. Pastikan formatnya CSV atau XLSX yang valid.');
        }

        $rows = array_map(fn ($row) => array_map(fn ($v) => $this->cell($v), $row), $rows);

        $headerAt = null;
        $map = [];
        foreach (array_slice($rows, 0, 10, true) as $i => $row) {
            $candidate = AlternativeColumns::mapHeader($row);
            if (isset($candidate['code']) && count($candidate) >= 3) {
                $headerAt = $i;
                $map = $candidate;
                break;
            }
        }

        if ($headerAt === null) {
            throw new ImportFileException('Baris header tidak ditemukan. Pastikan ada kolom "Kode" dan kolom lain sesuai template.');
        }

        $missing = array_diff(AlternativeColumns::required(), array_keys($map));
        if ($missing !== []) {
            $labels = array_map(fn ($field) => AlternativeColumns::FIELDS[$field][0], $missing);
            throw new ImportFileException('Kolom wajib tidak ditemukan: '.implode(', ', $labels).'.');
        }

        $records = [];
        foreach (array_slice($rows, $headerAt + 1, null, true) as $i => $row) {
            $data = [];
            foreach ($map as $field => $col) {
                $data[$field] = $row[$col] ?? null;
            }
            if (count(array_filter($data, fn ($v) => $v !== null)) === 0) {
                continue;
            }
            $records[] = ['line' => $i + 1, 'data' => $data];
        }

        if ($records === []) {
            throw new ImportFileException('Berkas tidak berisi baris data.');
        }
        if (count($records) > self::MAX_ROWS) {
            throw new ImportFileException('Jumlah baris melebihi batas '.self::MAX_ROWS.'. Pecah berkas menjadi beberapa bagian.');
        }

        return $records;
    }

    private function csvReader(string $path): Csv
    {
        $reader = new Csv();
        $reader->setDelimiter($this->detectDelimiter($path));
        $reader->setInputEncoding(Csv::GUESS_ENCODING);

        return $reader;
    }

    private function detectDelimiter(string $path): string
    {
        $handle = fopen($path, 'r');
        $lines = [];
        for ($i = 0; $i < 10 && ($line = fgets($handle)) !== false; $i++) {
            $lines[] = $line;
        }
        fclose($handle);

        $best = ',';
        $bestScore = 0;
        foreach ([';', ',', "\t"] as $delimiter) {
            $score = $lines === [] ? 0 : max(array_map(fn ($l) => substr_count($l, $delimiter), $lines));
            if ($score > $bestScore) {
                $best = $delimiter;
                $bestScore = $score;
            }
        }

        return $best;
    }

    private function cell(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        if (is_bool($value)) {
            return $value ? '1' : '0';
        }
        if (is_float($value) || is_int($value)) {
            return (is_float($value) && floor($value) == $value && abs($value) < 1e15) ? (string) (int) $value : (string) $value;
        }

        $text = trim((string) $value);

        return $text === '' ? null : $text;
    }
}