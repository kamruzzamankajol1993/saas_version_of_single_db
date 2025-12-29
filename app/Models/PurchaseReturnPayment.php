<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PurchaseReturnPayment extends Model
{
    use HasFactory;

    protected $fillable = [
        'purchase_return_id',
        'supplier_id',
        'return_invoice_no',
        'payment_type',
        'amount',
        'payment_date',
        'note',
    ];

    public function purchaseReturn()
    {
        return $this->belongsTo(PurchaseReturn::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }
}