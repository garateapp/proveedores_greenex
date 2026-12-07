<?php

namespace Database\Seeders;

use App\Models\Filter;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class FilterSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        Filter::insert([
            ['name' => 'Filtro 1', 'code' => 'F1', 'position' => 1, 'is_active' => true],
            ['name' => 'Filtro 2', 'code' => 'F2', 'position' => 2, 'is_active' => true],
            ['name' => 'Filtro 3', 'code' => 'F3', 'position' => 3, 'is_active' => true],
        ]);
    }
}
