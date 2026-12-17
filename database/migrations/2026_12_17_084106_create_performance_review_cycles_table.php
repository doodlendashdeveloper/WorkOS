<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('performance_review_cycles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('type', 30)->default('quarterly'); // monthly|quarterly|half_yearly|annual|probation|custom
            $table->date('start_date');
            $table->date('end_date');
            $table->date('submission_deadline')->nullable();
            $table->unsignedBigInteger('kpi_period_id')->nullable();
            $table->json('criteria')->nullable();       // [{name, weight}]
            $table->boolean('self_assessment_enabled')->default(true);
            $table->string('status', 20)->default('draft')->index(); // draft|open|closed
            $table->foreignId('created_by')->nullable()->constrained('employee_profiles')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'start_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('performance_review_cycles');
    }
};
