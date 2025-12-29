<?php

namespace App\Models;

use Stancl\Tenancy\Database\Models\Tenant as BaseTenant;
use Stancl\Tenancy\Contracts\TenantWithDatabase;
use Stancl\Tenancy\Database\Concerns\HasDatabase;
use Stancl\Tenancy\Database\Concerns\HasDomains;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Tenant extends BaseTenant implements TenantWithDatabase
{
    use HasDatabase, HasDomains, HasFactory;

    /**
     * The attributes that are mass assignable.
     * We must include 'data' here so your Controller can save to it.
     */
    // protected $fillable = [
    //     'id',   // Tenant ID (string)
    //     'data', // JSON data column
    // ];

    /**
     * The attributes that should be cast.
     * This converts the JSON in the database to a PHP Array automatically.
     */
    // protected $casts = [
    //     'data' => 'array',
    // ];

    /**
     * Custom Columns setup (Required by Stancl/Tenancy)
     */
    public static function getCustomColumns(): array
    {
        return [
            'id',
            'data',
        ];
    }

    /* -----------------------------------------------------------------
     |  RELATIONSHIPS
     | -----------------------------------------------------------------
     */

    /**
     * Relationship: A Tenant has ONE active subscription.
     */
    public function subscription()
    {
        return $this->hasOne(Subscription::class, 'tenant_id', 'id');
    }

    /**
     * Relationship: A Tenant has one Owner (User in System DB).
     */
    public function owner()
    {
        return $this->belongsTo(User::class, 'user_id'); 
    }
}