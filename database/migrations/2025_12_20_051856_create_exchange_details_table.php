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
        Schema::create('exchange_details', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('exchange_id');
            $table->unsignedBigInteger('product_id');
            $table->enum('type', ['return', 'new']); // 'return' = Customer Returning, 'new' = Customer Buying
            $table->string('sell_type')->default('unit'); // unit, stripe, box
            $table->decimal('price', 10, 2);
            $table->integer('quantity');
            $table->decimal('sub_total', 12, 2);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('exchange_details');
    }
};
