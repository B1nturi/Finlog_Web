<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Categories extends Model
{
    use SoftDeletes;
    
    protected $primaryKey = 'category_id';
    protected $fillable = [
        'category_name',
        'expense_type_id',
        'user_id',
    ];
}
