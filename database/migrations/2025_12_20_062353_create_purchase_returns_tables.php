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
        // ১. Purchase Return Header Table
        Schema::create('purchase_returns', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('supplier_id');
            // কোন পারচেজ ইনভয়েস থেকে রিটার্ন হচ্ছে (অপশনাল, তবে ট্র্যাকিংয়ের জন্য ভালো)
            $table->unsignedBigInteger('purchase_id')->nullable(); 
            
            $table->string('return_invoice_no')->unique(); // যেমন: RET-INV-2023...
            $table->date('return_date');
            
            // Financials
            $table->decimal('total_return_amount', 12, 2)->default(0); // মোট কত টাকার পণ্য ফেরত যাচ্ছে
            $table->decimal('refunded_amount', 12, 2)->default(0); // সাপ্লায়ার নগদ কত ফেরত দিল
            $table->decimal('due_amount', 12, 2)->default(0); // সাপ্লায়ারের কাছে আমরা কত পাব (Credit)
            
            $table->string('payment_type')->nullable(); // Cash, Adjustment, Bank etc.
            $table->text('note')->nullable();
            
            $table->timestamps();

            // Foreign Keys
            $table->foreign('supplier_id')->references('id')->on('suppliers')->onDelete('cascade');
            $table->foreign('purchase_id')->references('id')->on('purchases')->onDelete('set null');
        });

        // ২. Purchase Return Details Table (Product Lines)
        Schema::create('purchase_return_details', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('purchase_return_id');
            $table->unsignedBigInteger('product_id');
            
            $table->integer('quantity'); // কত পিস ফেরত যাচ্ছে (Unit calculation)
            $table->decimal('unit_price', 10, 2); // ফেরত দেওয়ার সময় দাম (Buying Price)
            $table->decimal('return_subtotal', 12, 2); // quantity * unit_price
            
            $table->string('return_reason')->nullable(); // কেন ফেরত দিচ্ছে (Damaged, Expired)
            
            $table->timestamps();

            // Foreign Keys
            $table->foreign('purchase_return_id')->references('id')->on('purchase_returns')->onDelete('cascade');
            $table->foreign('product_id')->references('id')->on('products')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('purchase_return_details');
        Schema::dropIfExists('purchase_returns');
    }
};