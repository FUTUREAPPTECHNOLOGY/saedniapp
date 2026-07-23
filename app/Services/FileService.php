<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class FileService
{
    public function __construct(
        private readonly string $defaultDisk = 'public'
    ) {}

    /**
     * Upload a file to the given folder and disk.
     */
    public function upload(UploadedFile $file, string $folder, ?string $disk = null): string
    {
        $disk = $disk ?? $this->defaultDisk;
        $filename = $this->generateFilename($file);
        $path = $folder . '/' . $filename;

        Storage::disk($disk)->putFileAs($folder, $file, $filename);

        return $path;
    }

    /**
     * Upload multiple files.
     */
    public function uploadMultiple(array $files, string $folder, ?string $disk = null): array
    {
        return array_map(
            fn(UploadedFile $file) => $this->upload($file, $folder, $disk),
            $files
        );
    }

    /**
     * Delete a file.
     */
    public function delete(?string $path, ?string $disk = null): bool
    {
        if (!$path) {
            return false;
        }

        $disk = $disk ?? $this->defaultDisk;
        return Storage::disk($disk)->delete($path);
    }

    /**
     * Replace an old file with a new one.
     */
    public function replace(?string $oldPath, UploadedFile $newFile, string $folder, ?string $disk = null): string
    {
        $this->delete($oldPath, $disk);
        return $this->upload($newFile, $folder, $disk);
    }

    /**
     * Get the URL for a file.
     */
    public function getUrl(?string $path, ?string $disk = null): ?string
    {
        if (!$path) {
            return null;
        }

        $disk = $disk ?? $this->defaultDisk;
        return Storage::disk($disk)->url($path);
    }

    /**
     * Get a temporary URL for a private file.
     */
    public function getTemporaryUrl(string $path, int $minutes = 60, ?string $disk = null): string
    {
        $disk = $disk ?? $this->defaultDisk;
        return Storage::disk($disk)->temporaryUrl($path, now()->addMinutes($minutes));
    }

    /**
     * Generate a unique filename preserving the extension.
     */
    private function generateFilename(UploadedFile $file): string
    {
        $extension = $file->extension() ?: $file->getClientOriginalExtension();

        return Str::uuid()->toString() . '.' . $extension;
    }
}
