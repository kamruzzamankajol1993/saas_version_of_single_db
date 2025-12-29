<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PaymentLog extends Model
{
    use HasFactory;

    protected $guarded = ['id'];
    protected $fillable = [
        'subscription_id',
        'tenant_id',
        'amount',
        'currency',
        'gateway',
        'payment_date',
        'status',
        'transaction_id',
        'meta_data',
    ];

    

    protected $casts = [
        'payment_date' => 'datetime',
        'meta_data' => 'array', // To store JSON response from gateways
    ];

    public function subscription()
    {
        return $this->belongsTo(Subscription::class);
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class, 'tenant_id', 'id');
    }
}