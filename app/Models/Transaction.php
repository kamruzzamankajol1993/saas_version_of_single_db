<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'account_id',
        'date',
        'type', // Credit, Debit
        'reason', // Deposit, Withdraw, Transfer
        'amount',
        'related_account_id',
        'note',
        'created_by',
    ];

    // Relationship: The account this transaction belongs to
    public function account()
    {
        return $this->belongsTo(Account::class, 'account_id');
    }

    // Relationship: The related account (for transfers)
    public function relatedAccount()
    {
        return $this->belongsTo(Account::class, 'related_account_id');
    }
}