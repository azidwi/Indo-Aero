<?php

namespace Database\Seeders;

use App\Imports\PartsImport;
use Illuminate\Database\Seeder;

class PartsSeeder extends Seeder
{
    public function run(): void
    {
        // Sheet "Warehouse 02" = daftar part terbaru dari inventory.
        $result = PartsImport::run(storage_path('app/inventory.xlsx'), 'Warehouse 02', replace: true);
        $this->command?->info("Import {$result['total']} part dari sheet {$result['sheet']}");
    }
}
