<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Exchange extends Model
{
    use HasFactory;

    protected $table = 'exchanges';

    protected $fillable = [
        'customer_id',
        'sell_id', // Reference to the original sale invoice
        'invoice_no',
        'exchange_date',
        'returned_amount',      // Total value of items returned by customer
        'new_purchase_amount',  // Total value of new items taken
        'payable_amount',       // Amount customer needs to pay (if New > Return)
        'refundable_amount',    // Amount shop needs to return (if Return > New)
        'paid_amount',          // Actual amount paid by customer
        'refunded_amount',      // Actual amount refunded to customer
        'note',
    ];

    /**
     * Get the customer associated with the exchange.
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    /**
     * Get the original sell invoice associated with this exchange.
     */
    public function originalSell(): BelongsTo
    {
        return $this->belongsTo(Sell::class, 'sell_id');
    }

    /**
     * Get the details (products returned or new) for this exchange.
     */
    public function details(): HasMany
    {
        return $this->hasMany(ExchangeDetail::class, 'exchange_id');
    }
}