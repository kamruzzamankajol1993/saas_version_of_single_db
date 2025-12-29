<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SellDetail extends Model
{
    use HasFactory;

    protected $table = 'sell_details';

    protected $fillable = [
        'sell_id',
        'product_id',
        'sell_type',  // 'unit', 'stripe', 'box'
        'price', // Stores the unit price at the time of sale
        'quantity',   // Total quantity
        'total_price',  // Line total price
    ];

    /**
     * Get the sell header that owns this detail.
     */
    public function sell(): BelongsTo
    {
        return $this->belongsTo(Sell::class, 'sell_id');
    }

    /**
     * Get the product associated with this line item.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }
}