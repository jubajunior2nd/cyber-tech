<?php

namespace Database\Seeders;

use App\Models\Warehouse;
use Illuminate\Database\Seeder;

class InventorySeeder extends Seeder
{
    public function run(): void
    {
        Warehouse::query()->firstOrCreate(
            ['code' => Warehouse::MAIN_CODE],
            ['name' => 'Main Warehouse', 'is_active' => true],
        );
    }
}
