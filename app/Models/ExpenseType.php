<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExpenseType extends Model
{
    protected $primaryKey = 'expense_type_id';
    protected $fillable = [
        'expense_type_name',
        'expense_type_id',
    ];
}
