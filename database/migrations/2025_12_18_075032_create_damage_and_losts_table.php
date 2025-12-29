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
        Schema::create('damage_and_losts', function (Blueprint $table) {
            $table->id();
            // Relationship to Product
            $table->foreignId('product_id')->constrained('products')->onDelete('cascade');
            
            // Relationship to User (Who reported it)
            // Assuming your auth table is 'users'. If it is 'admins', change 'users' to 'admins'
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            
            $table->integer('quantity');
            $table->string('type'); // Stores 'damaged' or 'lost'
            $table->date('date');
            $table->text('note')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('damage_and_losts');
    }
};
