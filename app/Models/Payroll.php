<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payroll extends Model
{
    use HasFactory;

    protected $fillable = [
        'employee_id',
        'salary_month',
        'basic_salary',
        'bonus',
        'overtime_amount',
        'advance_deduction',
        'fine_deduction',
        'net_salary',
        'payment_date',
        'payment_method',
        'status',
        'note',
    ];

    // Relationship with Employee
    public function employee()
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }
}