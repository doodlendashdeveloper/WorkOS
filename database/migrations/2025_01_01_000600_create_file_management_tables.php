<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('folders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('folders')->nullOnDelete();
            $table->string('name');
            $table->string('path')->nullable()->index();
            $table->foreignId('owner_id')->nullable()->constrained('employee_profiles')->nullOnDelete();
            $table->string('visibility', 30)->default('private')->index();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['parent_id', 'name']);
        });

        Schema::create('files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('folder_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('disk', 50)->default('local');
            $table->string('path');
            $table->string('mime_type')->nullable();
            $table->unsignedBigInteger('size_bytes')->default(0);
            $table->foreignId('uploaded_by')->nullable()->constrained('employee_profiles')->nullOnDelete();
            $table->string('visibility', 30)->default('private')->index();
            $table->unsignedSmallInteger('current_version')->default(1);
            $table->text('description')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['folder_id', 'name']);
            $table->index('uploaded_by');
        });

        Schema::create('file_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('file_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('version_number');
            $table->string('disk', 50)->default('local');
            $table->string('path');
            $table->unsignedBigInteger('size_bytes')->default(0);
            $table->text('change_description')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('employee_profiles')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['file_id', 'version_number']);
        });

        Schema::create('file_tags', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('color', 20)->nullable();
            $table->timestamps();
        });

        Schema::create('file_tag', function (Blueprint $table) {
            $table->id();
            $table->foreignId('file_id')->constrained()->cascadeOnDelete();
            $table->foreignId('file_tag_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['file_id', 'file_tag_id']);
        });

        Schema::create('file_permissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('file_id')->constrained()->cascadeOnDelete();
            $table->string('grantee_type', 20); // user | team | department
            $table->unsignedBigInteger('grantee_id');
            $table->boolean('can_view')->default(false);
            $table->boolean('can_download')->default(false);
            $table->boolean('can_upload')->default(false);
            $table->boolean('can_edit')->default(false);
            $table->boolean('can_delete')->default(false);
            $table->boolean('can_share')->default(false);
            $table->boolean('can_manage')->default(false);
            $table->timestamps();

            $table->unique(['file_id', 'grantee_type', 'grantee_id'], 'file_permissions_grantee_unique');
        });

        Schema::create('file_shares', function (Blueprint $table) {
            $table->id();
            $table->foreignId('file_id')->constrained()->cascadeOnDelete();
            $table->foreignId('shared_by')->nullable()->constrained('employee_profiles')->nullOnDelete();
            $table->string('shared_with_email')->nullable();
            $table->string('share_token', 64)->nullable()->unique();
            $table->string('permission', 20)->default('view');
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });

        Schema::create('file_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('file_id')->constrained()->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('employee_profiles')->nullOnDelete();
            $table->string('action', 60)->index();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['file_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('file_activities');
        Schema::dropIfExists('file_shares');
        Schema::dropIfExists('file_permissions');
        Schema::dropIfExists('file_tag');
        Schema::dropIfExists('file_tags');
        Schema::dropIfExists('file_versions');
        Schema::dropIfExists('files');
        Schema::dropIfExists('folders');
    }
};
