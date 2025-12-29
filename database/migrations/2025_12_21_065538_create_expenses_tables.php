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
        // 1. Expense Categories Table
        Schema::create('expense_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // e.g., Utility, Rent, Food
            $table->boolean('status')->default(1);
            $table->timestamps();
        });

        // 2. Expenses Table
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            
            $table->unsignedBigInteger('expense_category_id');
            $table->unsignedBigInteger('account_id'); // From which account money is paid
            
            $table->date('date');
            $table->decimal('amount', 15, 2);
            $table->string('reference_no')->nullable(); // Bill no or Voucher no
            $table->text('note')->nullable();
            
            $table->unsignedBigInteger('created_by')->nullable();

            $table->timestamps();

            // Foreign Keys
            $table->foreign('expense_category_id')->references('id')->on('expense_categories')->onDelete('cascade');
            $table->foreign('account_id')->references('id')->on('accounts')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('expense_categories');
    }
};