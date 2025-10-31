<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transfer extends Model
{
        protected $fillable = [
        'from_account_id',
        'to_account_id',
        'amount',
        'transfer_date',
        'notes',
    ];
}
