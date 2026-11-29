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
        foreach (['fee_types', 'billings', 'payment_items'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->unsignedBigInteger('national_share')->default(0)->after('region_share')->comment('Centavos');
            });
        }

        // Line items of a fee as printed on the national schedule, each owed to one level.
        Schema::create('fee_type_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fee_type_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->unsignedBigInteger('amount')->comment('Centavos');
            $table->string('allocation', 20);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // Copy of the fee's line items on a billing, kept as issued.
        Schema::create('billing_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('billing_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->unsignedBigInteger('amount')->comment('Centavos');
            $table->string('allocation', 20);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // Remittances to National are not tied to a district.
        Schema::table('remittances', function (Blueprint $table) {
            $table->foreignId('district_id')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('remittances', function (Blueprint $table) {
            $table->foreignId('district_id')->nullable(false)->change();
        });

        Schema::dropIfExists('billing_items');
        Schema::dropIfExists('fee_type_items');

        foreach (['fee_types', 'billings', 'payment_items'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->dropColumn('national_share');
            });
        }
    }
};
