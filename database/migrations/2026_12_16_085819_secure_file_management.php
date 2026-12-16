<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('folders', function (Blueprint $table) {
            $table->boolean('is_secure')->default(false)->after('visibility')->index();
            $table->string('vault_signature')->nullable()->after('is_secure');
            $table->timestamp('secured_at')->nullable()->after('vault_signature');
            $table->foreignId('secured_by')->nullable()->after('secured_at')->constrained('users')->nullOnDelete();
        });

        Schema::table('files', function (Blueprint $table) {
            $table->boolean('is_encrypted')->default(false)->after('visibility')->index();
            $table->string('encryption_algorithm', 30)->nullable()->after('is_encrypted');
            $table->string('encryption_key_id', 60)->nullable()->after('encryption_algorithm');
            $table->foreignId('encrypted_by')->nullable()->after('encryption_key_id')->constrained('users')->nullOnDelete();
            $table->timestamp('encrypted_at')->nullable()->after('encrypted_by');
        });

        Schema::create('folder_permissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('folder_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('role_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('granted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['folder_id', 'user_id']);
            $table->index(['folder_id', 'role_id']);
        });

        Schema::create('file_security_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('folder_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('file_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 60);
            $table->string('status', 20)->default('success'); // success | denied | failed
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent')->nullable();
            $table->json('meta')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['folder_id', 'action']);
            $table->index(['file_id', 'action']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('file_security_logs');
        Schema::dropIfExists('folder_permissions');
        Schema::table('files', function (Blueprint $table) {
            $table->dropConstrainedForeignId('encrypted_by');
            $table->dropColumn(['is_encrypted', 'encryption_algorithm', 'encryption_key_id', 'encrypted_at']);
        });
        Schema::table('folders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('secured_by');
            $table->dropColumn(['is_secure', 'vault_signature', 'secured_at']);
        });
    }
};
