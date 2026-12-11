<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notes', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->longText('content')->nullable();
            $table->foreignId('author_id')->nullable()->constrained('employee_profiles')->nullOnDelete();
            $table->string('category', 30)->default('personal')->index(); // personal | team | project | meeting | documentation | general
            $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('task_id')->nullable()->constrained()->nullOnDelete();
            $table->string('visibility', 20)->default('private')->index(); // private | selected | team | department | project | company
            $table->boolean('is_pinned')->default(false);
            $table->boolean('is_favorite')->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['author_id', 'category']);
            $table->index('project_id');
        });

        Schema::create('note_tags', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('color', 20)->nullable();
            $table->timestamps();
        });

        Schema::create('note_tag', function (Blueprint $table) {
            $table->id();
            $table->foreignId('note_id')->constrained()->cascadeOnDelete();
            $table->foreignId('note_tag_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['note_id', 'note_tag_id']);
        });

        Schema::create('note_shares', function (Blueprint $table) {
            $table->id();
            $table->foreignId('note_id')->constrained()->cascadeOnDelete();
            $table->foreignId('shared_by')->nullable()->constrained('employee_profiles')->nullOnDelete();
            $table->foreignId('shared_with_employee_id')->nullable()->constrained('employee_profiles')->cascadeOnDelete();
            $table->foreignId('team_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('department_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('permission', 20)->default('view');
            $table->timestamps();
        });

        Schema::create('note_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('note_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->string('title');
            $table->longText('content')->nullable();
            $table->foreignId('edited_by')->nullable()->constrained('employee_profiles')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['note_id', 'version']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('note_versions');
        Schema::dropIfExists('note_shares');
        Schema::dropIfExists('note_tag');
        Schema::dropIfExists('note_tags');
        Schema::dropIfExists('notes');
    }
};
