<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('chapters', function (Blueprint $table) {
            $table->foreignId('district_id')->nullable()->after('id')->constrained()->restrictOnDelete();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('level', 20)->nullable()->after('is_active');
            $table->foreignId('district_id')->nullable()->after('level')->constrained()->nullOnDelete();
            $table->foreignId('chapter_id')->nullable()->after('district_id')->constrained()->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('chapter_id');
            $table->dropConstrainedForeignId('district_id');
            $table->dropColumn('level');
        });

        Schema::table('chapters', function (Blueprint $table) {
            $table->dropConstrainedForeignId('district_id');
        });
    }
};
