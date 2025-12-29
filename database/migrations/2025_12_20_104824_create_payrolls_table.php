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
        Schema::create('payrolls', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('employee_id');
            
            // Salary Information
            $table->string('salary_month'); // Format: "January 2024" or "2024-01"
            $table->decimal('basic_salary', 12, 2)->default(0);
            
            // Additions
            $table->decimal('bonus', 12, 2)->default(0); // Festival or Performance Bonus
            $table->decimal('overtime_amount', 12, 2)->default(0); // If applicable
            
            // Deductions
            $table->decimal('advance_deduction', 12, 2)->default(0); // Deduction for advance salary
            $table->decimal('fine_deduction', 12, 2)->default(0); // Late fine or others
            
            // Final Calculation
            $table->decimal('net_salary', 12, 2); // (Basic + Bonus + Overtime) - (Advance + Fine)
            
            // Payment Info
            $table->date('payment_date')->nullable();
            $table->string('payment_method')->default('Cash'); // Cash, Bank, Mobile Banking
            $table->string('status')->default('Paid'); // Paid, Due/Pending
            
            $table->text('note')->nullable();
            $table->timestamps();

            // Foreign Key
            $table->foreign('employee_id')->references('id')->on('employees')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payrolls');
    }
};
