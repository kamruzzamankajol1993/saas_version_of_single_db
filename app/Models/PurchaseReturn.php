<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PurchaseReturn extends Model
{
    use HasFactory;

    protected $fillable = [
        'supplier_id',
        'purchase_id',
        'return_invoice_no',
        'return_date',
        'total_return_amount',
        'refunded_amount',
        'due_amount',
        'payment_type',
        'note'
    ];

    // Relationship with Supplier
    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    // Relationship with Original Purchase (Optional)
    public function originalPurchase()
    {
        return $this->belongsTo(Purchase::class, 'purchase_id');
    }

    // Relationship with Details
    public function details()
    {
        return $this->hasMany(PurchaseReturnDetail::class, 'purchase_return_id');
    }

    public function payments()
{
    return $this->hasMany(PurchaseReturnPayment::class);
}
}