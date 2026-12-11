<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TaskStatusSeeder extends Seeder
{
    public function run(): void
    {
        $statuses = [
            ['name' => 'Backlog', 'slug' => 'backlog', 'is_default' => true, 'is_closed' => false, 'position' => 1],
            ['name' => 'Assigned', 'slug' => 'assigned', 'is_default' => false, 'is_closed' => false, 'position' => 2],
            ['name' => 'In Progress', 'slug' => 'in-progress', 'is_default' => false, 'is_closed' => false, 'position' => 3],
            ['name' => 'On Hold', 'slug' => 'on-hold', 'is_default' => false, 'is_closed' => false, 'position' => 4],
            ['name' => 'Under Review', 'slug' => 'under-review', 'is_default' => false, 'is_closed' => false, 'position' => 5],
            ['name' => 'Revision Required', 'slug' => 'revision-required', 'is_default' => false, 'is_closed' => false, 'position' => 6],
            ['name' => 'Completed', 'slug' => 'completed', 'is_default' => false, 'is_closed' => true, 'position' => 7],
            ['name' => 'Cancelled', 'slug' => 'cancelled', 'is_default' => false, 'is_closed' => true, 'position' => 8],
        ];

        foreach ($statuses as $status) {
            DB::table('task_statuses')->updateOrInsert(
                ['slug' => $status['slug']],
                $status + ['created_at' => now(), 'updated_at' => now()]
            );
        }
    }
}
