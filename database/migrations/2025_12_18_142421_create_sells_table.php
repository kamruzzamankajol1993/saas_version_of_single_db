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
        Schema::create('sells', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_no')->unique();
            
            // Assuming you have a 'customers' table
            $table->unsignedBigInteger('customer_id')->nullable(); 
            $table->date('sell_date');
            
            // Payment & Calculation Info
            $table->decimal('sub_total', 10, 2)->default(0);
            $table->string('discount_type')->nullable(); // 'fixed' or 'percent'
            $table->decimal('discount', 10, 2)->default(0);
            $table->decimal('grand_total', 10, 2)->default(0); // Total Payable
            $table->decimal('paid_amount', 10, 2)->default(0);
            $table->decimal('due_amount', 10, 2)->default(0);
            $table->string('payment_type')->nullable(); // Bkash, Cash, etc.
            
            $table->timestamps();

            // Foreign Key Constraint (Optional - Uncomment if customers table exists)
            $table->foreign('customer_id')->references('id')->on('customers')->onDelete('cascade');
       
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sells');
    }
};
