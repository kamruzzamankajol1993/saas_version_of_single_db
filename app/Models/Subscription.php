<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Carbon\Carbon;

class Subscription extends Model
{
    use HasFactory;

    protected $guarded = ['id'];
    protected $fillable = [
        'tenant_id',
        'plan_id',
        'user_id',
        'status',
        'trial_ends_at',
        'starts_at',
        'ends_at',
        'cancelled_at',
    ];

    

    protected $casts = [
        'trial_ends_at' => 'datetime',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    /* -----------------------------------------------------------------
     |  RELATIONSHIPS
     | -----------------------------------------------------------------
     */

    public function plan()
    {
        return $this->belongsTo(Plan::class);
    }

    // Links to the Tenant (Pharmacy)
    public function tenant()
    {
        return $this->belongsTo(Tenant::class, 'tenant_id', 'id');
    }

    // Links to the System User (Owner in Landlord DB)
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function payments()
    {
        return $this->hasMany(PaymentLog::class);
    }

    /* -----------------------------------------------------------------
     |  HELPER METHODS (Logic)
     | -----------------------------------------------------------------
     */

    /**
     * Check if subscription is valid (Active or Trial)
     */
    public function isValid()
    {
        // 1. Check Paid Subscription
        if ($this->status === 'active') {
            return $this->ends_at && $this->ends_at->isFuture();
        }

        // 2. Check Trial
        if ($this->status === 'on_trial') {
            return $this->trial_ends_at && $this->trial_ends_at->isFuture();
        }

        return false;
    }

    /**
     * Renew subscription
     */
    public function renew($days)
    {
        $newEndDate = ($this->ends_at && $this->ends_at->isFuture())
            ? $this->ends_at->addDays($days)
            : now()->addDays($days);

        $this->update([
            'status' => 'active',
            'starts_at' => $this->starts_at ?? now(),
            'ends_at' => $newEndDate,
            'trial_ends_at' => null,
        ]);
    }
}