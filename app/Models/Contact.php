<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Contact extends Model
{
    use SoftDeletes;

    protected $fillable = ['user_id', 'name', 'contact_type', 'phone'];

    protected $appends = ['balance'];
    
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function transactions()
    {
        return $this->hasMany(Transaction::class, 'contact_id');
    }

    public function getBalanceAttribute(): float
    {
        $added = $this->transactions()
            ->whereHas('transactionType', fn ($query) => $query->where('operation', 'add'))
            ->sum('amount');
        $subtracted = $this->transactions()
            ->whereHas('transactionType', fn ($query) => $query->where('operation', 'subtract'))
            ->sum('amount');

        return (float) $added - (float) $subtracted;
    }
}
