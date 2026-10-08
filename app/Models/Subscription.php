<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Subscription extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'plan_id',
        'requested_plan_id',
        'status',
        'approved_by',
        'approved_at',
        'admin_notes',
        'current_period_start',
        'current_period_end',
        'canceled_at',
    ];

    protected function casts(): array
    {
        return [
            'approved_at' => 'datetime',
            'current_period_start' => 'datetime',
            'current_period_end' => 'datetime',
            'canceled_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class, 'plan_id');
    }

    public function requestedPlan(): BelongsTo
    {
        return $this->belongsTo(Plan::class, 'requested_plan_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function isActive(): bool
    {
        if ($this->status === 'active') {
            return true;
        }

        if ($this->isCanceled() && $this->current_period_end && $this->current_period_end->isFuture()) {
            return true;
        }

        return false;
    }

    public function isPending(): bool
    {
        return $this->status === 'pending' || !is_null($this->requested_plan_id);
    }

    public function isRejected(): bool
    {
        return $this->status === 'rejected';
    }

    public function isCanceled(): bool
    {
        return !is_null($this->canceled_at) || $this->status === 'canceled';
    }

    public function isExpired(): bool
    {
        if ($this->current_period_end && $this->current_period_end->isPast()) {
            return true;
        }

        return $this->status === 'expired';
    }
}