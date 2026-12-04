<?php

namespace Database\Seeders;

use App\Models\DiningTable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class TableSeeder extends Seeder
{
    public function run(): void
    {
        for ($i = 1; $i <= 8; $i++) {
            DiningTable::create([
                'label'    => 'Meja ' . $i,
                'status'   => 'AVAILABLE',
                'qr_token' => Str::random(40),
            ]);
        }
    }
}
