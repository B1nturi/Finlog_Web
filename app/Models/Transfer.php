<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class Transfer extends Model
{
    use HasUuids, SoftDeletes;

    protected $fillable = [
        'user_id',
        'from_account_id',
        'to_account_id',
        'amount',
        'transfer_date',
        'notes',
    ];
    protected $casts = [
        'transfer_date' => 'date',
        'amount' => 'decimal:2'
    ];
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
    public function fromAccount()
    {
        return $this->belongsTo(Account::class, 'from_account_id');
    }
    public function toAccount()
    {
        return $this->belongsTo(Account::class, 'to_account_id');
    }

}
