<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Akun admin awal. Ubah lewat .env (ADMIN_*) atau ganti password di menu Settings.
        User::updateOrCreate(
            ['username' => env('ADMIN_USERNAME', 'admin')],
            [
                'name'     => env('ADMIN_NAME', 'Admin'),
                'email'    => env('ADMIN_EMAIL', 'admin@indoaerosemesta.com'),
                'password' => env('ADMIN_PASSWORD', 'admin12345'),
            ]
        );

        $this->call(PartsSeeder::class);
    }
}
