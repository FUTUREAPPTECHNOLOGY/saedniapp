<?php

namespace App\Traits;

use App\Services\FileService;

trait HasImage
{
    /**
     * Get the image URL for this model.
     */
    public function getImageUrlAttribute(): ?string
    {
        $column = $this->imageColumn ?? 'image';
        $path = $this->getAttribute($column);

        if (!$path) {
            return $this->getDefaultImageUrl();
        }

        $disk = $this->imageDisk ?? null;
        return app(FileService::class)->getUrl($path, $disk);
    }

    /**
     * Get default image URL when no image is set.
     */
    protected function getDefaultImageUrl(): ?string
    {
        return null;
    }

    /**
     * Delete the associated image.
     */
    public function deleteImage(): bool
    {
        $column = $this->imageColumn ?? 'image';
        $path = $this->getAttribute($column);

        if ($path) {
            $disk = $this->imageDisk ?? null;
            app(FileService::class)->delete($path, $disk);
            $this->update([$column => null]);
            return true;
        }

        return false;
    }
}
