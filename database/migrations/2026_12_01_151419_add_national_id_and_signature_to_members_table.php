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
        Schema::table('members', function (Blueprint $table) {
            $table->string('national_id_no', 30)->nullable()->after('member_no')->index();
            $table->string('other_positions')->nullable()->after('batch_name');
            $table->string('signature_path')->nullable()->after('photo_path');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('members', function (Blueprint $table) {
            $table->dropIndex(['national_id_no']);
            $table->dropColumn(['national_id_no', 'other_positions', 'signature_path']);
        });
    }
};
