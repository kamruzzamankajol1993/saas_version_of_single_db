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
        Schema::create('advance_salaries', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('employee_id');
            
            $table->date('date'); // The date advance was taken
            $table->string('advance_month'); // Format: "2024-01" (The salary month it will be deducted from)
            $table->decimal('amount', 12, 2);
            
            // Status to track if it is already adjusted in payroll
            $table->boolean('is_deducted')->default(0); // 0 = Pending/Active, 1 = Deducted/Settled
            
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
        Schema::dropIfExists('advance_salaries');
    }
};
