<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class KpiCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            'Productivity',
            'Efficiency',
            'Quality',
            'Reliability',
            'Communication',
            'Professionalism',
        ];

        foreach ($categories as $name) {
            DB::table('kpi_categories')->updateOrInsert(
                ['name' => $name],
                ['is_active' => true, 'created_at' => now(), 'updated_at' => now()]
            );
        }
    }
}
