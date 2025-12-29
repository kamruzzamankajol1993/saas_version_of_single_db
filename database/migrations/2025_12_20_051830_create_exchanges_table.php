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
        Schema::create('exchanges', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->unsignedBigInteger('sell_id'); // Reference to Original Invoice
            $table->string('invoice_no')->unique(); // Exchange Invoice No
            $table->date('exchange_date');
            
            $table->decimal('returned_amount', 12, 2)->default(0); // Total value of returned items
            $table->decimal('new_purchase_amount', 12, 2)->default(0); // Total value of new items
            
            $table->decimal('payable_amount', 12, 2)->default(0); // If Customer needs to pay (New > Return)
            $table->decimal('refundable_amount', 12, 2)->default(0); // If Shop needs to refund (Return > New)
            
            $table->decimal('paid_amount', 12, 2)->default(0); // Amount paid by customer
            $table->decimal('refunded_amount', 12, 2)->default(0); // Amount refunded to customer
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('exchanges');
    }
};
