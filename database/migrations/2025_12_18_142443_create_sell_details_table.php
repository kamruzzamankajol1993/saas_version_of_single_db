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
        Schema::create('sell_details', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sell_id');
            $table->unsignedBigInteger('product_id');
            
            // Product Specific Info
            $table->string('sell_type')->nullable(); // Single Unit, Full Stripe, Full Box
            $table->decimal('price', 10, 2)->default(0); // Price at the moment of sale
            $table->integer('quantity')->default(0);
            $table->decimal('total_price', 10, 2)->default(0); // quantity * price



            // Foreign Key Constraints
            $table->foreign('sell_id')->references('id')->on('sells')->onDelete('cascade');
            // Assuming you have a 'products' table
            $table->foreign('product_id')->references('id')->on('products')->onDelete('cascade');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sell_details');
    }
};
