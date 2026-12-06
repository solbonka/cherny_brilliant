<?php

namespace App\Services;

use App\Models\ProductImage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Imagick;
use RuntimeException;
use Throwable;

class ProductImageOptimizer
{
    public function optimize(ProductImage $image): void
    {
        $disk = Storage::disk('public');

        if (! $disk->exists($image->path)) {
            return;
        }

        $source = $disk->path($image->path);
        $optimizedPath = 'products/optimized/'.$image->id.'.webp';
        $thumbnailPath = 'products/thumbnails/'.$image->id.'.webp';

        if (filled($image->optimized_path) || filled($image->thumbnail_path)) {
            $disk->delete(array_filter([$image->optimized_path, $image->thumbnail_path]));
            $image->forceFill(['optimized_path' => null, 'thumbnail_path' => null])->saveQuietly();
        }

        try {
            $this->writeWebp($source, $disk->path($optimizedPath), 1800, 84);
            $this->writeWebp($source, $disk->path($thumbnailPath), 520, 82);

            $image->forceFill([
                'optimized_path' => $optimizedPath,
                'thumbnail_path' => $thumbnailPath,
            ])->saveQuietly();
        } catch (Throwable $exception) {
            $disk->delete(array_filter([$optimizedPath, $thumbnailPath]));
            Log::warning('Could not optimize product image.', [
                'product_image_id' => $image->id,
                'error' => $exception->getMessage(),
            ]);
        }
    }

    private function writeWebp(string $source, string $destination, int $maxDimension, int $quality): void
    {
        $image = new Imagick($source);
        try {
            $image->autoOrientImage();
            $image->setIteratorIndex(0);
            $image->setImageFormat('webp');
            $image->setImageCompressionQuality($quality);
            $image->thumbnailImage($maxDimension, $maxDimension, true);
            $image->stripImage();

            $directory = dirname($destination);
            if (! is_dir($directory) && ! mkdir($directory, 0775, true) && ! is_dir($directory)) {
                throw new RuntimeException("Could not create image directory: {$directory}");
            }

            if (! $image->writeImage($destination)) {
                throw new RuntimeException("Could not write optimized image: {$destination}");
            }
        } finally {
            $image->clear();
            $image->destroy();
        }
    }
}
