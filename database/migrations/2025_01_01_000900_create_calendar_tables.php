<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('calendar_events', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('type', 30)->default('meeting')->index();
            $table->dateTime('start_at')->index();
            $table->dateTime('end_at')->nullable();
            $table->boolean('all_day')->default(false);
            $table->foreignId('organizer_id')->nullable()->constrained('employee_profiles')->nullOnDelete();
            $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('task_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('department_id')->nullable()->constrained()->nullOnDelete();
            $table->string('location')->nullable();
            $table->string('meeting_link')->nullable();
            $table->string('visibility', 20)->default('private')->index(); // private | team | department | company
            $table->string('recurrence_rule')->nullable();
            $table->string('status', 20)->default('confirmed')->index();
            $table->timestamps();

            $table->index(['start_at', 'end_at']);
        });

        Schema::create('event_participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained('calendar_events')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('employee_profiles')->cascadeOnDelete();
            $table->string('rsvp_status', 20)->default('pending'); // pending | accepted | declined | tentative
            $table->timestamp('responded_at')->nullable();
            $table->timestamps();

            $table->unique(['event_id', 'employee_id']);
        });

        Schema::create('event_reminders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained('calendar_events')->cascadeOnDelete();
            $table->foreignId('employee_id')->nullable()->constrained('employee_profiles')->cascadeOnDelete();
            $table->unsignedInteger('minutes_before')->default(15);
            $table->dateTime('remind_at')->index();
            $table->timestamp('sent_at')->nullable();
            $table->string('channel', 20)->default('in_app');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_reminders');
        Schema::dropIfExists('event_participants');
        Schema::dropIfExists('calendar_events');
    }
};
