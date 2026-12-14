<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('departments', function (Blueprint $table) {
            $table->string('status', 20)->default('active')->index()->after('head_id');
        });

        Schema::table('teams', function (Blueprint $table) {
            $table->string('code', 30)->nullable()->unique()->after('name');
            $table->string('status', 20)->default('active')->index()->after('lead_id');
        });
    }

    public function down(): void
    {
        Schema::table('departments', fn (Blueprint $t) => $t->dropColumn('status'));
        Schema::table('teams', fn (Blueprint $t) => $t->dropColumn(['code', 'status']));
    }
};
