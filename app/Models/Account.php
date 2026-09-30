<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Account extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'name',
        'exclude_from_total',
    ];

    protected $casts = [
        'exclude_from_total' => 'boolean',
    ];

    protected $appends = ['balance'];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function transactions()
    {
        return $this->hasMany(Transaction::class, 'account_id');
    }

    public function incomingTransactions()
    {
        return $this->hasMany(Transaction::class, 'to_account_id');
    }

    public function getBalanceAttribute(): float
    {
        $added = $this->transactions()
            ->whereHas('transactionType', fn ($query) => $query->where('operation', 'add'))
            ->sum('amount');
        $subtracted = $this->transactions()
            ->whereHas('transactionType', fn ($query) => $query->whereIn('operation', ['subtract', 'transfer']))
            ->sum('amount');
        $received = $this->incomingTransactions()
            ->whereHas('transactionType', fn ($query) => $query->where('operation', 'transfer'))
            ->sum('amount');

        return (float) $added - (float) $subtracted + (float) $received;
    }
}
