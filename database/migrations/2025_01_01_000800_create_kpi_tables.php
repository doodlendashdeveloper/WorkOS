<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kpi_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('kpi_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->foreignId('kpi_category_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('department_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('designation_id')->nullable()->constrained()->nullOnDelete();
            $table->text('description')->nullable();
            $table->string('reporting_frequency', 20)->default('monthly');
            $table->date('effective_from')->nullable();
            $table->date('effective_to')->nullable();
            $table->string('status', 20)->default('draft')->index();
            $table->foreignId('reviewer_id')->nullable()->constrained('employee_profiles')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('employee_profiles')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('kpi_indicators', function (Blueprint $table) {
            $table->id();
            $table->foreignId('template_id')->constrained('kpi_templates')->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->decimal('weight', 5, 2)->default(0);
            $table->string('measurement_method', 20)->default('manual'); // automatic | manual | hybrid
            $table->decimal('target_value', 12, 2)->nullable();
            $table->string('unit', 30)->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->index('template_id');
        });

        Schema::create('kpi_periods', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('type', 20)->default('monthly'); // daily | weekly | monthly | quarterly | yearly
            $table->date('start_date');
            $table->date('end_date');
            $table->string('status', 20)->default('open')->index();
            $table->timestamps();

            $table->index(['start_date', 'end_date']);
        });

        Schema::create('kpi_targets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('indicator_id')->constrained('kpi_indicators')->cascadeOnDelete();
            $table->foreignId('period_id')->constrained('kpi_periods')->cascadeOnDelete();
            $table->decimal('target_value', 12, 2);
            $table->string('unit', 30)->nullable();
            $table->timestamps();

            $table->unique(['indicator_id', 'period_id']);
        });

        Schema::create('employee_kpi_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employee_profiles')->cascadeOnDelete();
            $table->foreignId('template_id')->constrained('kpi_templates')->restrictOnDelete();
            $table->foreignId('period_id')->constrained('kpi_periods')->restrictOnDelete();
            $table->decimal('score', 5, 2)->default(0);
            $table->decimal('max_score', 5, 2)->default(100);
            $table->string('status', 20)->default('draft')->index(); // draft | submitted | approved | published
            $table->json('snapshot')->nullable(); // immutable KPI configuration at generation time
            $table->timestamp('calculated_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('employee_profiles')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->unique(['employee_id', 'template_id', 'period_id']);
            $table->index(['period_id', 'status']);
        });

        Schema::create('kpi_adjustments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_kpi_score_id')->constrained()->cascadeOnDelete();
            $table->foreignId('indicator_id')->nullable()->constrained('kpi_indicators')->nullOnDelete();
            $table->foreignId('adjusted_by')->nullable()->constrained('employee_profiles')->nullOnDelete();
            $table->text('reason');
            $table->decimal('old_value', 6, 2)->nullable();
            $table->decimal('new_value', 6, 2);
            $table->timestamp('created_at')->useCurrent();

            $table->index('employee_kpi_score_id');
        });

        Schema::create('performance_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employee_profiles')->cascadeOnDelete();
            $table->foreignId('reviewer_id')->nullable()->constrained('employee_profiles')->nullOnDelete();
            $table->foreignId('kpi_score_id')->nullable()->constrained('employee_kpi_scores')->nullOnDelete();
            $table->foreignId('period_id')->nullable()->constrained('kpi_periods')->nullOnDelete();
            $table->decimal('rating', 3, 2)->nullable();
            $table->text('strengths')->nullable();
            $table->text('areas_for_improvement')->nullable();
            $table->string('status', 20)->default('draft')->index();
            $table->timestamp('finalized_at')->nullable();
            $table->timestamps();

            $table->index(['employee_id', 'status']);
        });

        Schema::create('performance_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('review_id')->constrained('performance_reviews')->cascadeOnDelete();
            $table->foreignId('author_id')->nullable()->constrained('employee_profiles')->nullOnDelete();
            $table->text('body');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('performance_comments');
        Schema::dropIfExists('performance_reviews');
        Schema::dropIfExists('kpi_adjustments');
        Schema::dropIfExists('employee_kpi_scores');
        Schema::dropIfExists('kpi_targets');
        Schema::dropIfExists('kpi_periods');
        Schema::dropIfExists('kpi_indicators');
        Schema::dropIfExists('kpi_templates');
        Schema::dropIfExists('kpi_categories');
    }
};
