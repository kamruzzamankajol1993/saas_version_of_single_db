<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Account extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'type', // Cash, Bank, Mobile Banking
        'account_number',
        'bank_name',
        'opening_balance',
        'balance',
        'status',
        'note',
    ];
}