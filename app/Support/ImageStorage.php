<?php

namespace App\Support;

use App\Enums\ImagePreset;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Format;
use Intervention\Image\Laravel\Facades\Image;
use RuntimeException;
use Illuminate\Filesystem\FilesystemAdapter;

class ImageStorage
{
    private const WEBP_QUALITY_STEP = 5;

    private const DIMENSION_SCALE_STEP = 0.85;

    private const MINIMUM_DIMENSION = 320;

    private const DISK = 'public';

    /**
     * Convert, resize and compress an uploaded image to WebP.
     */
    private static function storeWebp(
        UploadedFile $image,
        string $directory,
        string $name,
        ImagePreset $preset = ImagePreset::GENERAL,
    ): string {
        $maxFileSize = $preset->maxFileSize();
        $maxWidth = $preset->maxWidth();
        $maxHeight = $preset->maxHeight();

        $dimensionScale = 1.0;

        while (true) {
            $targetWidth = max(
                1,
                (int) round($maxWidth * $dimensionScale),
            );

            $targetHeight = max(
                1,
                (int) round($maxHeight * $dimensionScale),
            );

            $encodedImage = Image::decode($image)
                ->scaleDown(
                    width: $targetWidth,
                    height: $targetHeight,
                );

            for (
                $quality = $preset->initialQuality();
                $quality >= $preset->minimumQuality();
                $quality -= self::WEBP_QUALITY_STEP
            ) {
                $webp = $encodedImage->encodeUsingFormat(
                    Format::WEBP,
                    quality: $quality,
                );

                $contents = (string) $webp;

                if (strlen($contents) > $maxFileSize) {
                    continue;
                }

                $filename = sprintf(
                    '%s-%s.webp',
                    Str::slug($name) ?: 'image',
                    Str::uuid(),
                );

                $path = trim($directory, '/') . '/' . $filename;

                $stored = Storage::disk(self::DISK)->put(
                    $path,
                    $contents,
                );

                if (!$stored) {
                    throw new RuntimeException(
                        'Failed to store the converted WebP image.',
                    );
                }

                return $path;
            }

            $dimensionScale *= self::DIMENSION_SCALE_STEP;

            if (
                (int) ($maxWidth * $dimensionScale) < self::MINIMUM_DIMENSION
                || (int) ($maxHeight * $dimensionScale) < self::MINIMUM_DIMENSION
            ) {
                throw new RuntimeException(
                    'The image could not be compressed to the required file size. '
                        . 'Please upload a smaller image.',
                );
            }
        }
    }

    /**
     * Store a new image and return its relative storage path.
     */
    public static function store(
        UploadedFile $image,
        string $directory,
        string $name,
        ImagePreset $preset = ImagePreset::GENERAL,
    ): string {
        return self::storeWebp(
            $image,
            $directory,
            $name,
            $preset,
        );
    }

    /**
     * Store a replacement image and delete the old image.
     */
    public static function replace(
        ?string $oldPath,
        UploadedFile $image,
        string $directory,
        string $name,
        ImagePreset $preset = ImagePreset::GENERAL,
    ): string {
        $newPath = self::storeWebp(
            $image,
            $directory,
            $name,
            $preset,
        );

        if ($oldPath && $oldPath !== $newPath) {
            Storage::disk(self::DISK)->delete($oldPath);
        }

        return $newPath;
    }

    /**
     * Delete an image from public storage.
     */
    public static function delete(?string $path): void
    {
        if ($path) {
            Storage::disk(self::DISK)->delete($path);
        }
    }
    /**
     * Return the public URL for a stored image.
     */
    public static function url(?string $path): ?string
    {
        if (!$path) {
            return null;
        }

        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk(self::DISK);

        return $disk->url($path);
    }

    /**
     * Create an image-update callback for Record::update().
     */
    public static function handleUpdate(
        object $dto,
        string $directory,
        string $nameField = 'title',
        ImagePreset $preset = ImagePreset::GENERAL,
    ): callable {
        return function ($record, array $data) use (
            $dto,
            $directory,
            $nameField,
            $preset,
        ): array {
            $oldPath = $record->image_url;

            /*
             * Explicitly remove the existing image.
             */
            if ($dto->remove_image ?? false) {
                $data['image_url'] = null;

                if ($oldPath) {
                    DB::afterCommit(static function () use ($oldPath): void {
                        self::delete($oldPath);
                    });
                }

                return $data;
            }

            /*
             * No new upload: preserve the existing image.
             */
            if (!($dto->image ?? null) instanceof UploadedFile) {
                unset($data['image_url']);

                return $data;
            }

            /*
             * Store the replacement image.
             */
            $newPath = self::storeWebp(
                $dto->image,
                $directory,
                (string) ($dto->{$nameField} ?? 'image'),
                $preset,
            );

            $data['image_url'] = $newPath;

            /*
             * Delete the old image only after commit.
             */
            if ($oldPath && $oldPath !== $newPath) {
                DB::afterCommit(static function () use ($oldPath): void {
                    self::delete($oldPath);
                });
            }

            return $data;
        };
    }
}
