<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = ['category_id', 'title', 'description', 'shop_title', 'shop_description', 'price', 'old_price', 'size', 'color', 'material', 'onec_ref', 'stock', 'is_published'];

    protected function casts(): array
    {
        return [
            'stock' => 'decimal:3',
            'is_published' => 'boolean',
        ];
    }

    public function getTitleAttribute($value): ?string
    {
        return $this->shop_title ?: $value;
    }

    public function getDescriptionAttribute($value): ?string
    {
        return $this->shop_description ?: $value;
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->orderBy('size')->orderBy('color')->orderBy('name');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}
