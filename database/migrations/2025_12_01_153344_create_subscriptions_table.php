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
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            // Tenant ID স্ট্রিং হতে পারে (যেমন: 'pharmacy_abc')
            $table->string('tenant_id'); 
            $table->foreignId('plan_id')->constrained();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->enum('status', ['on_trial', 'active', 'expired', 'cancelled'])->default('on_trial');
            
            $table->dateTime('trial_ends_at')->nullable();
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable(); // Cron Job এই ডেট চেক করবে
            $table->dateTime('cancelled_at')->nullable();
            
            $table->timestamps();
            
            // ইনডেক্সিং (দ্রুত কুয়েরির জন্য)
            $table->index(['tenant_id', 'status']);
            $table->index('ends_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('subscriptions');
    }
};
