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
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            
            // Foreign Keys columns
            $table->unsignedBigInteger('designation_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable(); // ইউজার আইডি যুক্ত করা হলো
            
            $table->decimal('salary', 12, 2)->default(0);
            $table->date('joining_date')->nullable();
            
            $table->string('image')->nullable();
            $table->string('nid')->nullable();
            $table->text('address')->nullable();
            
            $table->boolean('status')->default(1);
            $table->timestamps();

            // Foreign Key Constraints
            $table->foreign('designation_id')->references('id')->on('designations')->onDelete('set null');

            // অপশনাল: ইউজার টেবিলের সাথে রিলেশন (যদি ইউজার ডিলিট হয়, এখানে নাল হয়ে যাবে)
            $table->foreign('user_id')->references('id')->on('users')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('employees');
    }
};
