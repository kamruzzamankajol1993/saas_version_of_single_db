<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExchangeDetail extends Model
{
    use HasFactory;

    protected $table = 'exchange_details';

    protected $fillable = [
        'exchange_id',
        'product_id',
        'type',       // 'return' (Customer Returned) or 'new' (Customer Bought)
        'sell_type',  // 'unit', 'stripe', 'box'
        'price',      // Unit price at the time of exchange
        'quantity',   // Quantity exchanged
        'sub_total',  // Line total (price * quantity)
    ];

    /**
     * Get the exchange header that owns this detail.
     */
    public function exchange(): BelongsTo
    {
        return $this->belongsTo(Exchange::class, 'exchange_id');
    }

    /**
     * Get the product associated with this detail.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }
}