<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pin each payment to the club that collected it, so a member's transfer does not move money already
     * collected by the old club onto the new club's remittances.
     */
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->foreignId('chapter_id')->nullable()->after('member_id')->constrained()->restrictOnDelete();
        });

        DB::table('payments')->update([
            'chapter_id' => DB::raw('(SELECT members.chapter_id FROM members WHERE members.id = payments.member_id)'),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('chapter_id');
        });
    }
};
