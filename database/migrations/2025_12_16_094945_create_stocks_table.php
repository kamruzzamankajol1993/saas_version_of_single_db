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
        Schema::create('stocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->onDelete('cascade');
            
            // Optional: Link to specific purchase detail to track where this batch came from
            $table->foreignId('purchase_detail_id')->nullable()->constrained('purchase_details')->onDelete('cascade');

            // Current available quantity
            $table->integer('quantity'); 
            
            // Important for Pharmacy (FIFO/FEFO)
            $table->date('expiry_date')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stocks');
    }
};
