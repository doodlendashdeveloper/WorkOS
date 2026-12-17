<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('performance_reviews', function (Blueprint $table) {
            $table->foreignId('cycle_id')->nullable()->after('id')
                ->constrained('performance_review_cycles')->nullOnDelete();
            $table->json('self_assessment')->nullable()->after('areas_for_improvement');
            $table->json('criteria_scores')->nullable()->after('self_assessment'); // [{criterion, rating, weight, comment}]
            $table->text('manager_feedback')->nullable()->after('criteria_scores');
            $table->text('recommendations')->nullable()->after('manager_feedback');
            $table->timestamp('self_assessment_at')->nullable()->after('recommendations');
            $table->timestamp('manager_review_at')->nullable()->after('self_assessment_at');
        });
    }

    public function down(): void
    {
        Schema::table('performance_reviews', function (Blueprint $table) {
            $table->dropConstrainedForeignId('cycle_id');
            $table->dropColumn(['self_assessment', 'criteria_scores', 'manager_feedback', 'recommendations', 'self_assessment_at', 'manager_review_at']);
        });
    }
};
