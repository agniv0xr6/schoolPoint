<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

final class StudentImportParser
{
    /**
     * Read a CSV, Excel (.xlsx) or Word (.docx) table into raw headers + rows.
     *
     * @return array{headers: array<int, string>, rows: array<int, array<int, string>>}
     */
    public function parse(UploadedFile $file): array
    {
        $extension = strtolower((string) $file->getClientOriginalExtension());

        [$headers, $rows] = match ($extension) {
            'csv', 'txt' => $this->parseCsv($file->getRealPath()),
            'xlsx' => $this->parseXlsx($file->getRealPath()),
            'docx' => $this->parseDocx($file->getRealPath()),
            default => throw new RuntimeException(__('messages.import_unsupported_file')),
        };

        $headers = array_values(array_map(fn ($header) => trim((string) $header), $headers));

        if (count($headers) < 2) {
            throw new RuntimeException(__('messages.import_unreadable_file'));
        }

        if ($rows === []) {
            throw new RuntimeException(__('messages.import_no_rows'));
        }

        return ['headers' => $headers, 'rows' => $rows];
    }

    /** @return array{0: array<int, string>, 1: array<int, array<int, string>>} */
    private function parseCsv(string $path): array
    {
        $handle = fopen($path, 'r');

        if (! $handle) {
            throw new RuntimeException(__('messages.import_unreadable_file'));
        }

        $headers = fgetcsv($handle, 0, ',', '"', '');

        if ($headers) {
            $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $headers[0]);
        }

        $rows = [];

        while (($values = fgetcsv($handle, 0, ',', '"', '')) !== false) {
            if ($this->blank($values)) {
                continue;
            }

            $rows[] = array_map(fn ($value) => trim((string) $value), $values);
        }

        fclose($handle);

        return [$headers ?: [], $rows];
    }

    /** @return array{0: array<int, string>, 1: array<int, array<int, string>>} */
    private function parseXlsx(string $path): array
    {
        $zip = new ZipArchive();

        if ($zip->open($path) !== true) {
            throw new RuntimeException(__('messages.import_unreadable_file'));
        }

        try {
            $shared = $this->sharedStrings($zip);
            $sheetPath = $this->firstSheetPath($zip);
            $xml = $zip->getFromName($sheetPath);

            if ($xml === false) {
                throw new RuntimeException(__('messages.import_unreadable_file'));
            }

            $sheet = simplexml_load_string($xml);

            if (! $sheet instanceof SimpleXMLElement) {
                throw new RuntimeException(__('messages.import_unreadable_file'));
            }

            $rows = [];

            foreach ($sheet->sheetData->row as $row) {
                $cells = [];

                foreach ($row->c as $cell) {
                    $index = $this->columnIndex((string) $cell['r']);
                    $type = (string) $cell['t'];
                    $value = (string) $cell->v;

                    if ($type === 's') {
                        $value = $shared[(int) $value] ?? '';
                    } elseif ($type === 'inlineStr') {
                        $value = '';
                        foreach ($cell->is->t as $text) {
                            $value .= (string) $text;
                        }
                    } elseif ($type === 'b') {
                        $value = $value === '1' ? 'Yes' : 'No';
                    }

                    $cells[$index] = trim($value);
                }

                if ($cells === []) {
                    continue;
                }

                $max = max(array_keys($cells));
                $line = [];

                for ($index = 0; $index <= $max; $index++) {
                    $line[] = $cells[$index] ?? '';
                }

                if ($this->blank($line)) {
                    continue;
                }

                $rows[] = $line;
            }

            $headers = array_shift($rows) ?? [];

            return [$headers, $rows];
        } finally {
            $zip->close();
        }
    }

    /** @return array{0: array<int, string>, 1: array<int, array<int, string>>} */
    private function parseDocx(string $path): array
    {
        $zip = new ZipArchive();

        if ($zip->open($path) !== true) {
            throw new RuntimeException(__('messages.import_unreadable_file'));
        }

        try {
            $xml = $zip->getFromName('word/document.xml');

            if ($xml === false) {
                throw new RuntimeException(__('messages.import_unreadable_file'));
            }

            $document = simplexml_load_string($xml);

            if (! $document instanceof SimpleXMLElement) {
                throw new RuntimeException(__('messages.import_unreadable_file'));
            }

            $namespace = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';
            $document->registerXPathNamespace('w', $namespace);

            $tables = $document->xpath('//w:tbl');

            if ($tables === false || $tables === []) {
                throw new RuntimeException(__('messages.import_word_no_table'));
            }

            $table = $tables[0];
            $table->registerXPathNamespace('w', $namespace);
            $rows = [];

            foreach ($table->xpath('w:tr') ?: [] as $row) {
                $row->registerXPathNamespace('w', $namespace);
                $line = [];

                foreach ($row->xpath('w:tc') ?: [] as $cell) {
                    $cell->registerXPathNamespace('w', $namespace);
                    $text = '';

                    foreach ($cell->xpath('.//w:t') ?: [] as $node) {
                        $text .= (string) $node;
                    }

                    $line[] = trim($text);
                }

                if (! $this->blank($line)) {
                    $rows[] = $line;
                }
            }

            $headers = array_shift($rows) ?? [];

            return [$headers, $rows];
        } finally {
            $zip->close();
        }
    }

    /** @return array<int, string> */
    private function sharedStrings(ZipArchive $zip): array
    {
        $xml = $zip->getFromName('xl/sharedStrings.xml');

        if ($xml === false) {
            return [];
        }

        $shared = simplexml_load_string($xml);

        if (! $shared instanceof SimpleXMLElement) {
            return [];
        }

        $strings = [];

        foreach ($shared->si as $item) {
            $value = '';

            foreach ($item->xpath('.//t') ?: [] as $text) {
                $value .= (string) $text;
            }

            if ($value === '' && isset($item->t)) {
                $value = (string) $item->t;
            }

            $strings[] = $value;
        }

        return $strings;
    }

    private function firstSheetPath(ZipArchive $zip): string
    {
        if ($zip->locateName('xl/worksheets/sheet1.xml') !== false) {
            return 'xl/worksheets/sheet1.xml';
        }

        for ($index = 0; $index < $zip->numFiles; $index++) {
            $name = (string) $zip->getNameIndex($index);

            if (preg_match('#^xl/worksheets/sheet\d+\.xml$#', $name)) {
                return $name;
            }
        }

        throw new RuntimeException(__('messages.import_unreadable_file'));
    }

    private function columnIndex(string $reference): int
    {
        $letters = preg_replace('/[^A-Z]/', '', strtoupper($reference));
        $index = 0;

        foreach (str_split((string) $letters) as $letter) {
            $index = ($index * 26) + (ord($letter) - 64);
        }

        return max(0, $index - 1);
    }

    /** @param array<int, mixed> $values */
    private function blank(array $values): bool
    {
        foreach ($values as $value) {
            if (trim((string) $value) !== '') {
                return false;
            }
        }

        return true;
    }
}
