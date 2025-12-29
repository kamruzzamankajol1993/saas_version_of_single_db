<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Feature extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $fillable = [
        'name',
        'code',
        'type',
    ];

    public function plans()
    {
        return $this->belongsToMany(Plan::class, 'plan_features')
                    ->withPivot('value');
    }
}