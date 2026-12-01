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
        Schema::create('letters_of_intent', function (Blueprint $table) {
            $table->id();
            $table->string('level', 20);
            $table->foreignId('chapter_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('district_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('type', 30)->index();
            $table->date('letter_date');
            $table->date('event_date')->nullable();
            $table->time('event_time')->nullable();
            $table->string('venue')->nullable();
            $table->string('salutation', 150);
            $table->text('body');
            $table->date('completed_on')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('letter_of_intent_member', function (Blueprint $table) {
            $table->foreignId('letter_of_intent_id')->constrained('letters_of_intent')->cascadeOnDelete();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->primary(['letter_of_intent_id', 'member_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('letter_of_intent_member');
        Schema::dropIfExists('letters_of_intent');
    }
};
