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
        Schema::table('products', function (Blueprint $table) {
            // Adding new columns after 'per_unit_buying_price' for logical grouping
            $table->decimal('selling_price_per_stripe', 10, 2)->default(0)->after('per_unit_buying_price');
            $table->decimal('buying_price_per_stripe', 10, 2)->default(0)->after('selling_price_per_stripe');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['selling_price_per_stripe', 'buying_price_per_stripe']);
        });
    }
};
