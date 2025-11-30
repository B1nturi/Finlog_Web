<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Categories extends Model
{
    protected $primaryKey = 'category_id';
    protected $fillable = [
        'category_name',
        'type',
        'user_id',
    ];
}
