<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
        protected $fillable = [
        'account_id',
        'category_id',
        'type',
        'amount',
        'transaction_date',
        'notes',
    ];
}
