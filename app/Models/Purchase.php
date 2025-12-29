<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Purchase extends Model
{
    use HasFactory;

    protected $fillable = [
        'supplier_id',
        'invoice_no',
        'purchase_date',
        'invoice_image',
        'sub_total',
        'discount',
        'shipping_cost',      // Added
        'grand_total',
        'paid_amount',
        'due_amount',
        'is_online_purchase', // Added
        'payment_type',
        'note', // Added
    ];

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function details()
    {
        return $this->hasMany(PurchaseDetail::class);
    }

    // Add this inside Purchase class
public function payments()
{
    return $this->hasMany(PurchasePayment::class);
}
}