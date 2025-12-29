<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Expense extends Model
{
    use HasFactory;

    protected $fillable = [
        'expense_category_id',
        'account_id',
        'date',
        'amount',
        'reference_no',
        'note',
        'created_by',
    ];

    // Relationship with Category
    public function category()
    {
        return $this->belongsTo(ExpenseCategory::class, 'expense_category_id');
    }

    // Relationship with Account (Payment Source)
    public function account()
    {
        return $this->belongsTo(Account::class, 'account_id');
    }
}