<?php

namespace App\Imports;

use App\Models\Part;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Membaca file inventory (Excel) lalu memasukkannya ke tabel parts.
 * Header kolom dicari otomatis (PART NUMBER, DESCRIPTION, BIN, QTY, UNIT),
 * jadi format Warehouse 01 maupun Warehouse 02 sama-sama bisa dibaca.
 */
class PartsImport
{
    /** @return array{sheet:string, total:int} */
    public static function run(string $path, ?string $sheet = null, bool $replace = false): array
    {
        $reader = IOFactory::createReaderForFile($path);
        $reader->setReadDataOnly(true);

        if ($sheet) {
            $names = $reader->listWorksheetNames($path);
            $match = collect($names)->first(fn ($n) => strcasecmp(trim($n), trim($sheet)) === 0);
            if (! $match) {
                throw new \InvalidArgumentException('Sheet "'.$sheet.'" tidak ditemukan. Sheet yang ada: '.implode(', ', $names));
            }
            $reader->setLoadSheetsOnly([$match]);
        }

        $worksheet = $reader->load($path)->getSheet(0);
        $rows = $worksheet->toArray(null, false, false, false);

        [$headerIndex, $cols] = self::findHeader($rows);

        $batch = [];
        $seen = [];
        foreach (array_slice($rows, $headerIndex + 1) as $row) {
            $number = trim((string) ($row[$cols['part number']] ?? ''));
            $name = strtoupper(trim(preg_replace('/\s+/', ' ', (string) ($row[$cols['description']] ?? ''))));
            if ($number === '' || $name === '') {
                continue;
            }
            $bin = strtoupper(trim((string) ($row[$cols['bin']] ?? '')));
            $key = $number.'|'.$bin;
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;

            $batch[] = [
                'part_number' => $number,
                'description' => $name,
                'bin'         => $bin,
                'qty'         => max(0, (int) ($row[$cols['qty']] ?? 0)),
                'unit'        => isset($cols['unit']) ? (trim((string) ($row[$cols['unit']] ?? '')) ?: null) : null,
                'category'    => Part::categorize($name),
            ];
        }

        if ($replace) {
            Part::query()->delete();
        }

        $now = now();
        foreach (array_chunk($batch, 400) as $chunk) {
            $chunk = array_map(fn ($r) => $r + ['created_at' => $now, 'updated_at' => $now], $chunk);
            Part::upsert($chunk, ['part_number', 'bin'], ['description', 'qty', 'unit', 'category', 'updated_at']);
        }

        return ['sheet' => $worksheet->getTitle(), 'total' => count($batch)];
    }

    private static function findHeader(array $rows): array
    {
        foreach ($rows as $i => $row) {
            $map = [];
            foreach ($row as $c => $cell) {
                $label = strtolower(trim(preg_replace('/\s+/', ' ', (string) $cell)));
                if (in_array($label, ['part number', 'description', 'bin', 'qty', 'unit'], true)) {
                    $map[$label] = $c;
                }
            }
            if (isset($map['part number'], $map['description'], $map['bin'])) {
                $map['qty'] = $map['qty'] ?? -1;
                return [$i, $map];
            }
        }
        throw new \InvalidArgumentException('Kolom PART NUMBER, DESCRIPTION, dan BIN tidak ditemukan di sheet ini.');
    }
}
