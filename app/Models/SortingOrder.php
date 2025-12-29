<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SortingOrder extends Model
{
    use HasFactory;

    protected $table = 'sorting_orders';

    protected $fillable = [
        'supplier_id',
        'brand_id',
        'product_id',
        'product_name',
        'quantity',
        'buying_price',
        'purchase_type', // 'piece' or 'box'
        'status',        // 'normal', 'emergency', 'sort', 'customer_need'
    ];

    /**
     * Get the supplier associated with this order item.
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    /**
     * Get the brand associated with this order item.
     */
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class, 'brand_id');
    }

    /**
     * Get the product details.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }
}