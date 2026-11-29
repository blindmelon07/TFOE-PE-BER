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
        Schema::create('remittances', function (Blueprint $table) {
            $table->id();
            $table->string('reference_no', 30)->unique();
            $table->string('type', 30);
            $table->foreignId('district_id')->constrained()->restrictOnDelete();
            $table->foreignId('chapter_id')->nullable()->constrained()->restrictOnDelete();
            $table->date('period_from')->nullable();
            $table->date('period_to');
            $table->unsignedBigInteger('amount')->comment('Centavos');
            $table->unsignedInteger('payment_count');
            $table->string('status', 20)->default('submitted');
            $table->date('remitted_on');
            $table->string('transfer_reference', 100)->nullable();
            $table->string('remarks')->nullable();
            $table->string('proof_path')->nullable();
            $table->foreignId('submitted_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('submitted_at');
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->string('decision_note')->nullable();
            $table->timestamps();

            $table->index(['type', 'status']);
        });

        Schema::create('remittance_payment', function (Blueprint $table) {
            $table->id();
            $table->foreignId('remittance_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payment_id')->constrained()->restrictOnDelete();
            $table->string('type', 30);
            $table->unsignedBigInteger('amount')->comment('Share of the payment covered, in centavos');
            // True while the remittance is submitted or confirmed, NULL once rejected or cancelled.
            // NULLs are distinct in unique indexes, so a payment can be remitted only once per type
            // while released attempts stay on record.
            $table->boolean('active')->nullable()->default(true);
            $table->timestamps();

            $table->unique(['payment_id', 'type', 'active']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('remittance_payment');
        Schema::dropIfExists('remittances');
    }
};
