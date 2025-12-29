<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Plan extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

     protected $fillable = [
        'name',
        'slug',
        'description',
        'price',
        'currency',
        'duration_days',
        'is_active',
          'is_popular',
     ];

    // Automatically generate slug if not provided
    protected static function boot()
    {
        parent::boot();
        static::creating(function ($plan) {
            if (empty($plan->slug)) {
                $plan->slug = Str::slug($plan->name);
            }
        });
    }

    /* -----------------------------------------------------------------
     |  RELATIONSHIPS
     | -----------------------------------------------------------------
     */

    // Relation to Pivot Table
    public function planFeatures()
    {
        return $this->hasMany(PlanFeature::class);
    }

    // Direct relation to Features (Many-to-Many)
    public function features()
    {
        return $this->belongsToMany(Feature::class, 'plan_features')
                    ->withPivot('value')
                    ->withTimestamps();
    }

    // Helper to get a specific feature value
    public function getFeatureValue($code)
    {
        $feature = $this->features()->where('code', $code)->first();
        return $feature ? $feature->pivot->value : null;
    }
}