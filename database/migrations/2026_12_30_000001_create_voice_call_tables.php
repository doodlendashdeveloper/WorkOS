<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('call_sessions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('conversation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('caller_employee_id')->constrained('employee_profiles')->cascadeOnDelete();
            $table->string('room_name')->unique();
            $table->string('status', 20)->default('ringing');
            $table->string('end_reason', 30)->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->timestamps();

            $table->index(['conversation_id', 'status', 'created_at']);
        });

        Schema::create('call_session_participants', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('call_session_id')->constrained('call_sessions')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('employee_profiles')->cascadeOnDelete();
            $table->string('state', 20)->default('invited');
            $table->timestamp('responded_at')->nullable();
            $table->timestamps();

            $table->unique(['call_session_id', 'employee_id']);
            $table->index(['employee_id', 'state']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('call_session_participants');
        Schema::dropIfExists('call_sessions');
    }
};
