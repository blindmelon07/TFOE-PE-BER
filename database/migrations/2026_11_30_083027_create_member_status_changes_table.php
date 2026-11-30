<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('member_status_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->string('from_status', 20)->nullable();
            $table->string('to_status', 20);
            $table->date('effective_on');
            $table->string('reason', 255)->nullable();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['member_id', 'effective_on']);
        });

        // Give existing members a starting entry so no history begins empty.
        DB::table('members')->orderBy('id')->chunkById(500, function ($members): void {
            DB::table('member_status_changes')->insert($members->map(fn (object $member): array => [
                'member_id' => $member->id,
                'from_status' => null,
                'to_status' => $member->status,
                'effective_on' => substr((string) ($member->initiated_at ?? $member->created_at ?? now()), 0, 10),
                'reason' => 'Status at the start of status history',
                'changed_by' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ])->all());
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('member_status_changes');
    }
};
