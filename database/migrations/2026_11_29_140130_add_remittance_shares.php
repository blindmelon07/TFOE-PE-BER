<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Fixed district and regional shares, in centavos. The club keeps the rest.
     * Fee types define them, billings copy them when issued, and payment items record
     * the share of each amount actually paid.
     */
    public function up(): void
    {
        foreach (['fee_types', 'billings', 'payment_items'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->unsignedBigInteger('district_share')->default(0)->after('amount')->comment('Centavos');
                $table->unsignedBigInteger('region_share')->default(0)->after('district_share')->comment('Centavos');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (['fee_types', 'billings', 'payment_items'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->dropColumn(['district_share', 'region_share']);
            });
        }
    }
};
