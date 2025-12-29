<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Employee extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'phone',
        'email',
        'designation_id',
        'user_id', // Optional
        'salary',
        'joining_date',
        'image',
        'nid',
        'address',
        'status',
    ];

    // Relationship with Designation
    public function designation()
    {
        return $this->belongsTo(Designation::class, 'designation_id');
    }

    // Optional: Relationship with User (Login Access)
    
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

}