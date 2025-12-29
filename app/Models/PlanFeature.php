<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PlanFeature extends Model
{

    use HasFactory;
    
    protected $guarded = ['id'];
    protected $fillable = [
        'plan_id',
        'feature_id',
        'value',
    ];

     public function plan()
    {
        return $this->belongsTo(Plan::class);
    }

    public function feature()
    {
        return $this->belongsTo(Feature::class);
    }
}
