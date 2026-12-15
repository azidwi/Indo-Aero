<?php

namespace App\Exports;

use App\Models\Part;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class PartsExport implements FromQuery, WithHeadings, WithMapping, ShouldAutoSize
{
    public function query()
    {
        return Part::query()->orderBy('description')->orderBy('part_number');
    }

    public function headings(): array
    {
        return ['PART NUMBER', 'DESCRIPTION', 'BIN', 'QTY', 'UNIT'];
    }

    public function map($part): array
    {
        return [$part->part_number, $part->description, $part->bin, $part->qty, $part->unit];
    }
}
