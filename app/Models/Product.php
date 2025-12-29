<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_name',
        'product_code',
        'product_slug',
        'short_description',
        'product_image',
        'category_id',
        'child_category_id',
        'brand_id',
        'unit_id',
        'supplier_id',
        'group_id',
        'product_type_id',
        'sell_type_id',
        'rack_id',
        'min_discount',
        'max_discount',
        'entry_date',
        'entry_time',
        'per_unit_selling_price',
        'per_unit_buying_price',
        'selling_price_per_stripe', // <--- Added
        'buying_price_per_stripe',  // <--- Added
        'total_unit_per_stripe',
        'total_stripe_per_box',
        'total_medicine_quantity_per_box',
        'selling_price_per_box',
        'buying_price_per_box',
        'available_status',
    ];

    /**
     * Boot method to handle model events.
     */
    protected static function boot()
    {
        parent::boot();

        // Auto-generate slug on creation
        static::creating(function ($product) {
            if (empty($product->product_slug)) {
                $product->product_slug = Str::slug($product->product_name);
            }
            // Set entry date/time to current BD time if not provided
            if (empty($product->entry_date)) {
                $product->entry_date = date('Y-m-d');
            }
            if (empty($product->entry_time)) {
                // Setting time to Asia/Dhaka
                $product->entry_time = now()->setTimezone('Asia/Dhaka')->format('H:i:s');
            }
        });

        // Auto-update slug on update if name changes
        static::updating(function ($product) {
            if ($product->isDirty('product_name')) {
                $product->product_slug = Str::slug($product->product_name);
            }
        });
    }

    // --- Relationships ---

    public function category()
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function childCategory()
    {
        return $this->belongsTo(Category::class, 'child_category_id');
    }

    public function brand()
    {
        return $this->belongsTo(Brand::class, 'brand_id');
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    public function medicineGroup()
    {
        return $this->belongsTo(MedicineGroup::class, 'group_id');
    }

    public function productType()
    {
        return $this->belongsTo(ProductType::class, 'product_type_id');
    }

    public function sellType()
    {
        return $this->belongsTo(SellType::class, 'sell_type_id');
    }

    public function rack()
    {
        return $this->belongsTo(Rack::class, 'rack_id');
    }

    public function unit()
    {
        return $this->belongsTo(Unit::class, 'unit_id');
    }
}