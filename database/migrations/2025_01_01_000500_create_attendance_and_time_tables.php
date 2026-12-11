<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employee_profiles')->cascadeOnDelete();
            $table->date('work_date')->index();
            $table->dateTime('check_in_at')->nullable();
            $table->dateTime('check_out_at')->nullable();
            $table->unsignedInteger('break_minutes')->default(0);
            $table->unsignedInteger('total_minutes')->default(0);
            $table->unsignedInteger('late_minutes')->default(0);
            $table->unsignedInteger('early_departure_minutes')->default(0);
            $table->unsignedInteger('overtime_minutes')->default(0);
            $table->string('status', 30)->default('present')->index();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['employee_id', 'work_date']);
            $table->index(['work_date', 'status']);
        });

        Schema::create('break_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attendance_session_id')->constrained()->cascadeOnDelete();
            $table->dateTime('started_at');
            $table->dateTime('ended_at')->nullable();
            $table->unsignedInteger('duration_minutes')->nullable();
            $table->string('type', 30)->default('break');
            $table->timestamps();

            $table->index(['attendance_session_id', 'started_at']);
        });

        Schema::create('task_time_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employee_profiles')->cascadeOnDelete();
            $table->foreignId('task_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
            $table->text('description')->nullable();
            $table->dateTime('started_at')->nullable();
            $table->dateTime('ended_at')->nullable();
            $table->unsignedBigInteger('duration_seconds')->default(0);
            $table->boolean('is_manual')->default(false);
            $table->string('source', 20)->default('timer');
            $table->timestamps();

            $table->index(['employee_id', 'started_at']);
            $table->index(['task_id', 'started_at']);
            $table->index(['project_id', 'started_at']);
        });

        // Enforces at most one open (running) timer per employee:
        // active_flag is 1 while ended_at IS NULL and NULL otherwise, so the
        // unique index only ever sees one non-NULL value per employee.
        Schema::table('task_time_entries', function (Blueprint $table) {
            $table->unsignedTinyInteger('active_flag')
                ->storedAs('CASE WHEN ended_at IS NULL THEN 1 ELSE NULL END')
                ->nullable();
            $table->unique(['employee_id', 'active_flag']);
        });

        Schema::create('time_adjustments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employee_profiles')->cascadeOnDelete();
            $table->foreignId('task_time_entry_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('attendance_session_id')->nullable()->constrained()->nullOnDelete();
            $table->integer('adjustment_minutes');
            $table->text('reason');
            $table->string('status', 30)->default('pending')->index();
            $table->foreignId('requested_by')->nullable()->constrained('employee_profiles')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('employee_profiles')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('attendance_correction_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employee_profiles')->cascadeOnDelete();
            $table->foreignId('attendance_session_id')->nullable()->constrained()->nullOnDelete();
            $table->dateTime('requested_check_in')->nullable();
            $table->dateTime('requested_check_out')->nullable();
            $table->text('reason');
            $table->string('status', 30)->default('pending')->index();
            $table->foreignId('reviewed_by')->nullable()->constrained('employee_profiles')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_correction_requests');
        Schema::dropIfExists('time_adjustments');
        Schema::table('task_time_entries', function (Blueprint $table) {
            $table->dropUnique(['employee_id', 'active_flag']);
            $table->dropColumn('active_flag');
        });
        Schema::dropIfExists('task_time_entries');
        Schema::dropIfExists('break_sessions');
        Schema::dropIfExists('attendance_sessions');
    }
};
