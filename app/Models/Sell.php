<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sell extends Model
{
    use HasFactory;

    protected $table = 'sells';

    protected $fillable = [
        'customer_id',
        'invoice_no',
        'sell_date',
        'sub_total',
        'discount_type', // 'fixed' or 'percent'
        'discount',
        'grand_total',
        'paid_amount',
        'due_amount',
        'payment_type', // 'Cash', 'Bkash', 'Card'
    ];

    /**
     * Get the customer associated with the sale.
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    /**
     * Get the details (products) for the sale.
     */
    public function details(): HasMany
    {
        return $this->hasMany(SellDetail::class, 'sell_id');
    }

    /**
     * Get the payment history for the sale.
     */
    public function payments(): HasMany
    {
        return $this->hasMany(SellPayment::class, 'sell_id');
    }
}