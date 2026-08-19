<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    protected $fillable = [
        'external_id', 'parent_external_id', 'parent_id', 'name', 'name_ar',
        'slug', 'level', 'purpose', 'display_priority', 'roles', 'location_depth_limits',
    ];

    protected $casts = [
        'roles' => 'array',
        'location_depth_limits' => 'array',
    ];

    public function parent()
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(Category::class, 'parent_id');
    }

    public function fields()
    {
        return $this->hasMany(CategoryField::class);
    }

    public function ads()
    {
        return $this->hasMany(Ad::class);
    }
}