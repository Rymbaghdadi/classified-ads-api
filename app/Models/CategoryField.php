<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CategoryField extends Model
{
    protected $fillable = [
        'category_id', 'external_id', 'attribute', 'name', 'value_type',
        'filter_type', 'is_required', 'group_index', 'display_priority',
        'min_value', 'max_value', 'min_length', 'max_length', 'state',
    ];

    protected $casts = [
        'is_required' => 'boolean',
    ];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function options()
    {
        return $this->hasMany(CategoryFieldOption::class);
    }

    public function isMultiChoice(): bool
    {
        return $this->filter_type === 'multiple_choice';
    }

    public function isChoiceField(): bool
    {
        return in_array($this->value_type, ['enum']) || $this->options()->exists();
    }
}