<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Category extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'type',
        'icon',
        'parent_id',
        'user_id',
        'can_be_parent',
    ];

    protected $casts = [
        'can_be_parent' => 'boolean',
    ];

    public function parent()
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(Category::class, 'parent_id');
    }

    public function descendants()
    {
        return $this->children()->with('descendants');
    }
    
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
