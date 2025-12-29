<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SellPayment extends Model
{
    use HasFactory;

    protected $table = 'sell_payments';

    protected $fillable = [
        'sell_id',
        'customer_id',
        'invoice_no',
        'amount',
        'payment_type', // 'Cash', 'Bkash', 'Card'
        'payment_date',
        'note',
    ];

    /**
     * Get the sell invoice associated with this payment.
     */
    public function sell(): BelongsTo
    {
        return $this->belongsTo(Sell::class, 'sell_id');
    }

    /**
     * Get the customer who made this payment.
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }
}