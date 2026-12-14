<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TaskStatusSeeder extends Seeder
{
    public function run(): void
    {
        // Statuses matching the existing Kanban/task UI workflow.
        $statuses = [
            ['name' => 'Backlog', 'slug' => 'backlog', 'color' => 'gray', 'is_default' => true, 'is_closed' => false, 'position' => 1],
            ['name' => 'To Do', 'slug' => 'to-do', 'color' => 'blue', 'is_default' => false, 'is_closed' => false, 'position' => 2],
            ['name' => 'In Progress', 'slug' => 'in-progress', 'color' => 'amber', 'is_default' => false, 'is_closed' => false, 'position' => 3],
            ['name' => 'In Review', 'slug' => 'in-review', 'color' => 'violet', 'is_default' => false, 'is_closed' => false, 'position' => 4],
            ['name' => 'Blocked', 'slug' => 'blocked', 'color' => 'red', 'is_default' => false, 'is_closed' => false, 'position' => 5],
            ['name' => 'Completed', 'slug' => 'completed', 'color' => 'green', 'is_default' => false, 'is_closed' => true, 'position' => 6],
            ['name' => 'Cancelled', 'slug' => 'cancelled', 'color' => 'slate', 'is_default' => false, 'is_closed' => true, 'position' => 7],
        ];

        foreach ($statuses as $status) {
            DB::table('task_statuses')->updateOrInsert(
                ['slug' => $status['slug']],
                $status + ['created_at' => now(), 'updated_at' => now()]
            );
        }

        // Retire legacy demo statuses that are no longer part of the workflow
        // unless tasks still reference them.
        DB::table('task_statuses')
            ->whereNotIn('slug', array_column($statuses, 'slug'))
            ->whereNotExists(function ($q) {
                $q->select(DB::raw(1))->from('tasks')->whereColumn('tasks.status_id', 'task_statuses.id');
            })
            ->delete();
    }
}
