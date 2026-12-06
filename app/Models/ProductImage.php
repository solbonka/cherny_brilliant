<?php

namespace App\Models;

use App\Services\ProductImageOptimizer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class ProductImage extends Model
{
    protected $fillable = ['product_id', 'path', 'optimized_path', 'thumbnail_path', 'is_main', 'sort_order'];

    protected $appends = ['url', 'thumbnail_url'];

    protected static function booted(): void
    {
        static::saved(function (self $image): void {
            if ($image->wasChanged('path') || blank($image->optimized_path) || blank($image->thumbnail_path)) {
                app(ProductImageOptimizer::class)->optimize($image);
            }
        });

        static::deleted(function (self $image): void {
            Storage::disk('public')->delete(array_filter([$image->optimized_path, $image->thumbnail_path, $image->path]));
        });
    }

    public function getUrlAttribute(): string
    {
        return asset('storage/'.($this->optimized_path ?: $this->path));
    }

    public function getThumbnailUrlAttribute(): string
    {
        return asset('storage/'.($this->thumbnail_path ?: $this->optimized_path ?: $this->path));
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
