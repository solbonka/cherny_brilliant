<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    protected $fillable = ['name', 'shop_name', 'parent_id', 'onec_ref', 'is_visible', 'is_featured'];

    protected $casts = ['is_visible' => 'boolean', 'is_featured' => 'boolean'];

    public function getNameAttribute($value): ?string
    {
        return $this->shop_name ?: $value;
    }

    // Дочерние категории
    public function children(): HasMany
    {
        return $this->hasMany(__CLASS__, 'parent_id');
    }

    // Родительская категория
    public function parent(): BelongsTo
    {
        return $this->belongsTo(__CLASS__, 'parent_id');
    }

    public function childrenRecursive(): Builder|HasMany
    {
        return $this->children()->with('childrenRecursive');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
