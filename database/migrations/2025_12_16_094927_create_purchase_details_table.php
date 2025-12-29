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
        Schema::create('purchase_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_id')->constrained('purchases')->onDelete('cascade');
            $table->foreignId('product_id')->constrained('products')->onDelete('cascade');
            
            // Quantity entered by user (Box count or Unit count depending on sell Type)
            $table->integer('quantity'); 
            
            // Price Logic: This will store the "Buying Price" input
            $table->decimal('unit_price', 10, 2); 
            $table->decimal('sub_total', 12, 2);
            
            // Logic: 1 = Paid, 0 = Free
            $table->boolean('is_free')->default(0); 
            
            $table->date('expiry_date')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('purchase_details');
    }
};
