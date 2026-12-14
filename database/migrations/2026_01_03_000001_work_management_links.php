<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Columns guarded individually: dev databases created before these
        // fields were formalised may already contain them.
        Schema::table('tasks', function (Blueprint $table) {
            if (! Schema::hasColumn('tasks', 'milestone_id')) {
                $table->foreignId('milestone_id')->nullable()->after('project_id')
                    ->constrained('milestones')->nullOnDelete();
            }
        });

        Schema::table('milestones', function (Blueprint $table) {
            if (! Schema::hasColumn('milestones', 'owner_id')) {
                $table->foreignId('owner_id')->nullable()->after('project_id')
                    ->constrained('employee_profiles')->nullOnDelete();
            }
            if (! Schema::hasColumn('milestones', 'start_date')) {
                $table->date('start_date')->nullable()->after('description');
            }
        });

        Schema::table('projects', function (Blueprint $table) {
            if (! Schema::hasColumn('projects', 'budget')) {
                $table->decimal('budget', 14, 2)->nullable()->after('progress');
            }
        });

        Schema::table('files', function (Blueprint $table) {
            if (! Schema::hasColumn('files', 'project_id')) {
                $table->foreignId('project_id')->nullable()->after('folder_id')
                    ->constrained('projects')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('files', function (Blueprint $table) {
            if (Schema::hasColumn('files', 'project_id')) {
                $table->dropConstrainedForeignId('project_id');
            }
        });
        Schema::table('projects', function (Blueprint $table) {
            if (Schema::hasColumn('projects', 'budget')) {
                $table->dropColumn('budget');
            }
        });
        Schema::table('milestones', function (Blueprint $table) {
            if (Schema::hasColumn('milestones', 'start_date')) {
                $table->dropColumn('start_date');
            }
            if (Schema::hasColumn('milestones', 'owner_id')) {
                $table->dropConstrainedForeignId('owner_id');
            }
        });
        Schema::table('tasks', function (Blueprint $table) {
            if (Schema::hasColumn('tasks', 'milestone_id')) {
                $table->dropConstrainedForeignId('milestone_id');
            }
        });
    }
};
