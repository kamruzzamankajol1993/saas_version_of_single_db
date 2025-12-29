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
        Schema::create('accounts', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // e.g., "Main Cash", "DBBL Account", "Bkash Merchant"
            $table->string('type')->default('Cash'); // Cash, Bank, Mobile Banking
            
            $table->string('account_number')->nullable(); // Nullable for Cash
            $table->string('bank_name')->nullable(); // e.g., "Islami Bank", "Nagad"
            
            // Balance Info
            $table->decimal('opening_balance', 15, 2)->default(0);
            $table->decimal('balance', 15, 2)->default(0); // Current Balance (will change with transactions)
            
            $table->boolean('status')->default(1); // 1=Active, 0=Inactive
            $table->text('note')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('accounts');
    }
};
