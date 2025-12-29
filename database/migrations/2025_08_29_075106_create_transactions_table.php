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
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            // The account where the transaction is happening
            $table->unsignedBigInteger('account_id');
            
            $table->date('date');
            
            // Type: 'Credit' (Add Money) or 'Debit' (Minus Money)
            $table->enum('type', ['Credit', 'Debit']); 
            
            // Reason: 'Deposit', 'Withdraw', 'Transfer', 'Salary', 'Expense', 'Sales', 'Purchase'
            $table->string('reason'); 
            
            $table->decimal('amount', 15, 2);
            
            // Optional: To track transfers (e.g., Transfer from Acc A -> Acc B)
            // If type is Debit (Transfer Out), this stores the destination account ID
            // If type is Credit (Transfer In), this stores the source account ID
            $table->unsignedBigInteger('related_account_id')->nullable(); 
            
            $table->text('note')->nullable();
            
            // Optional: Track who created the transaction
            $table->unsignedBigInteger('created_by')->nullable(); 

            $table->timestamps();

            // Foreign Keys
            $table->foreign('account_id')->references('id')->on('accounts')->onDelete('cascade');
            $table->foreign('related_account_id')->references('id')->on('accounts')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
