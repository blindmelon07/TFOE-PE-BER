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
        Schema::create('member_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('application_type', 20)->nullable();

            $table->string('place_of_birth')->nullable();
            $table->string('blood_type', 5)->nullable();
            $table->string('religion', 100)->nullable();
            $table->string('height', 20)->nullable();
            $table->string('weight', 20)->nullable();
            $table->string('nationality', 50)->nullable();

            // Government ID numbers are encrypted at rest.
            $table->text('gsis_sss_no')->nullable();
            $table->text('philhealth_no')->nullable();
            $table->text('hdmf_no')->nullable();
            $table->text('tin')->nullable();

            $table->string('business_name')->nullable();
            $table->string('business_position')->nullable();
            $table->string('business_length', 50)->nullable();
            $table->string('spouse_name')->nullable();
            $table->string('emergency_contact_name')->nullable();
            $table->string('emergency_contact_number', 30)->nullable();

            $table->string('tertiary_school')->nullable();
            $table->string('tertiary_year', 10)->nullable();
            $table->string('tertiary_course')->nullable();
            $table->string('postgrad_school')->nullable();
            $table->string('postgrad_year', 10)->nullable();
            $table->string('postgrad_course')->nullable();
            $table->string('hobbies')->nullable();

            foreach (['present', 'work'] as $prefix) {
                $table->string("{$prefix}_unit", 50)->nullable();
                $table->string("{$prefix}_house", 50)->nullable();
                $table->string("{$prefix}_street")->nullable();
                $table->string("{$prefix}_subdivision")->nullable();
                $table->string("{$prefix}_barangay")->nullable();
                $table->string("{$prefix}_city")->nullable();
                $table->string("{$prefix}_postal_code", 10)->nullable();
            }

            $table->string('facebook')->nullable();
            $table->string('employment_status', 30)->nullable();
            $table->string('company_type', 30)->nullable();
            $table->string('work_email')->nullable();
            $table->string('work_facebook')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('member_applications');
    }
};
