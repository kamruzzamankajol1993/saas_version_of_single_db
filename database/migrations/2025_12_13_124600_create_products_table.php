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
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            // Basic Info
            $table->string('product_name');
            $table->string('product_code');
            $table->string('product_slug')->unique();
            $table->text('short_description')->nullable();
            $table->string('product_image')->nullable();
            
            // Foreign Keys (All Nullable)
            $table->foreignId('category_id')->nullable()->constrained('categories')->onDelete('set null');
            $table->foreignId('child_category_id')->nullable()->constrained('categories')->onDelete('set null');
            $table->foreignId('brand_id')->nullable()->constrained('brands')->onDelete('set null');
            $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->onDelete('set null');
            $table->foreignId('group_id')->nullable()->constrained('medicine_groups')->onDelete('set null');
            $table->foreignId('product_type_id')->nullable()->constrained('product_types')->onDelete('set null');
            $table->foreignId('sell_type_id')->nullable()->constrained('sell_types')->onDelete('set null');
            $table->foreignId('rack_id')->nullable()->constrained('racks')->onDelete('set null');

            // Pricing & Discount
            $table->decimal('min_discount', 8, 2)->default(0);
            $table->decimal('max_discount', 8, 2)->default(0);
            
            // Entry Details
            $table->date('entry_date')->nullable();
            $table->time('entry_time')->nullable();

            // Unit Calculations
            $table->decimal('per_unit_selling_price', 10, 2)->default(0);
            $table->decimal('per_unit_buying_price', 10, 2)->default(0);
            
            $table->integer('total_unit_per_stripe')->default(0);
            $table->integer('total_stripe_per_box')->default(0);
            $table->integer('total_medicine_quantity_per_box')->default(0);
            
            $table->decimal('selling_price_per_box', 10, 2)->default(0);
            $table->decimal('buying_price_per_box', 10, 2)->default(0);

            // Status
            $table->tinyInteger('available_status')->default(1);
             $table->string('unit_id', 50)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
