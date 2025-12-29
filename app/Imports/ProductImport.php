<?php

namespace App\Imports;

use App\Models\Product;
use App\Models\Category;
use App\Models\Brand;
use App\Models\Unit;
use App\Models\Supplier;
use App\Models\MedicineGroup;
use App\Models\ProductType;
use App\Models\SellType;
use App\Models\Rack;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Illuminate\Support\Str;

class ProductImport implements ToModel, WithHeadingRow
{
    /**
    * @param array $row
    *
    * @return \Illuminate\Database\Eloquent\Model|null
    */
    public function model(array $row)
    {
        // --- 1. Helper to Clean Price Data ---
        // This fixes the "1 1 5" error by removing spaces and ensuring it's a number
        $cleanPrice = function($value) {
            // Remove everything except numbers and dots
            $cleaned = preg_replace('/[^0-9.]/', '', $value); 
            return is_numeric($cleaned) ? (float)$cleaned : 0;
        };

        // --- 2. Generate Unique Slug ---
        $originalSlug = Str::slug($row['product_name']);
        $slug = $originalSlug;
        $count = 1;
        while (Product::where('product_slug', $slug)->exists()) {
            $slug = $originalSlug . '-' . $count;
            $count++;
        }

        // --- 3. Generate Unique Product Code ---
        // Format: PRD-YYMMDD-RANDOM
        do {
            $productCode = 'PRD-' . date('ymd') . '-' . strtoupper(Str::random(4));
        } while (Product::where('product_code', $productCode)->exists());

        // --- 4. Clean & Prepare Numeric Values ---
        $perUnitSelling = $cleanPrice($row['per_unit_selling_price'] ?? 0);
        $perUnitBuying  = $cleanPrice($row['per_unit_buying_price'] ?? 0);
        
        $unitPerStripe  = $cleanPrice($row['total_unit_per_stripe'] ?? 1);
        // Ensure unitPerStripe is at least 1 to avoid division by zero errors later
        if ($unitPerStripe < 1) $unitPerStripe = 1;

        $stripePerBox   = $cleanPrice($row['total_stripe_per_box'] ?? 1);
        if ($stripePerBox < 1) $stripePerBox = 1;

        $sellingBox     = $cleanPrice($row['selling_price_per_box'] ?? 0);
        $buyingBox      = $cleanPrice($row['buying_price_per_box'] ?? 0);
        
        // Calculate Total Qty (if not provided)
        $totalQty = $cleanPrice($row['total_medicine_quantity_per_box'] ?? ($unitPerStripe * $stripePerBox));

        // Calculate Stripe Prices
        $sellingPricePerStripe = $perUnitSelling * $unitPerStripe;
        $buyingPricePerStripe  = $perUnitBuying * $unitPerStripe;

        // --- 5. Lookup IDs from Names (Foreign Keys) ---
        
        $categoryId = isset($row['category_id']) 
            ? Category::where('name', $row['category_id'])->value('id') 
            : null;

        $childCategoryId = isset($row['child_category_id']) 
            ? Category::where('name', $row['child_category_id'])->whereNotNull('parent_id')->value('id') 
            : null;

        $brandId = isset($row['brand_id']) 
            ? Brand::where('name', $row['brand_id'])->value('id') 
            : null;

        $unitId = isset($row['unit_id']) 
            ? Unit::where('name', $row['unit_id'])->value('id') 
            : null;

        // Using 'company_name' for Supplier based on your Supplier model
        $supplierId = isset($row['supplier_id']) 
            ? Supplier::where('company_name', $row['supplier_id'])->value('id') 
            : null;

        $groupId = isset($row['group_id']) 
            ? MedicineGroup::where('name', $row['group_id'])->value('id') 
            : null;

        $productTypeId = isset($row['product_type_id']) 
            ? ProductType::where('name', $row['product_type_id'])->value('id') 
            : null;

        $sellTypeId = isset($row['sell_type_id']) 
            ? SellType::where('name', $row['sell_type_id'])->value('id') 
            : null;

        $rackId = isset($row['rack_id']) 
            ? Rack::where('name', $row['rack_id'])->value('id') 
            : null;

        // --- 6. Create Product ---
        return new Product([
            'product_name'                    => $row['product_name'],
            'product_slug'                    => $slug,
            'product_code'                    => $productCode,
            'product_image'                   => $row['product_image'] ?? null,
            
            // Foreign Keys
            'category_id'                     => $categoryId,
            'child_category_id'               => $childCategoryId,
            'brand_id'                        => $brandId,
            'unit_id'                         => $unitId,
            'supplier_id'                     => $supplierId,
            'group_id'                        => $groupId,
            'product_type_id'                 => $productTypeId,
            'sell_type_id'                    => $sellTypeId,
            'rack_id'                         => $rackId,

            // Prices & Qty
            'per_unit_selling_price'          => $perUnitSelling,
            'per_unit_buying_price'           => $perUnitBuying,
            
            'total_unit_per_stripe'           => $unitPerStripe,
            'total_stripe_per_box'            => $stripePerBox,
            'total_medicine_quantity_per_box' => $totalQty,
            
            'selling_price_per_box'           => $sellingBox,
            'buying_price_per_box'            => $buyingBox,
            
            // Auto-Calculated Fields
            'selling_price_per_stripe'        => $sellingPricePerStripe,
            'buying_price_per_stripe'         => $buyingPricePerStripe,
            
            // Defaults
            'available_status'                => 1,
            'entry_date'                      => date('Y-m-d'),
            'entry_time'                      => now()->setTimezone('Asia/Dhaka')->format('H:i:s'),
        ]);
    }
}