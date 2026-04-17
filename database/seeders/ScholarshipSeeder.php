<?php

namespace Database\Seeders;

use App\Models\Scholarship;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ScholarshipSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
         Scholarship::insert([
            ['code' => 'E', 'type' => 'estudio' ],
            ['code' => 'T', 'type' => 'transporte' ],
        ]);
    }
}
