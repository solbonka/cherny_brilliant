<?php

namespace App\Console\Commands;

use App\Models\ProductImage;
use App\Services\ProductImageOptimizer;
use Illuminate\Console\Command;

class OptimizeProductImages extends Command
{
    protected $signature = 'products:optimize-images';

    protected $description = 'Generate optimized WebP files and thumbnails for existing product images';

    public function handle(ProductImageOptimizer $optimizer): int
    {
        $processed = 0;
        $failed = 0;

        ProductImage::query()
            ->whereNull('optimized_path')
            ->orWhereNull('thumbnail_path')
            ->chunkById(100, function ($images) use ($optimizer, &$processed, &$failed): void {
                foreach ($images as $image) {
                    $optimizer->optimize($image);
                    $optimizedImage = $image->fresh();

                    if (filled($optimizedImage?->optimized_path) && filled($optimizedImage?->thumbnail_path)) {
                        $processed++;
                    } else {
                        $failed++;
                    }
                }
            });

        $this->info("Optimized: {$processed}; failed: {$failed}.");

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }
}
