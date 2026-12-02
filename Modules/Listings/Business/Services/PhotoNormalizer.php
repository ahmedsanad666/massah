<?php

declare(strict_types=1);

namespace Modules\Listings\Business\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use RuntimeException;
use Spatie\Image\Enums\ImageDriver;
use Spatie\Image\Image;

// WHY: Every upload is re-encoded before it is stored. That (1) removes EXIF, including the
// seller's GPS position, (2) fixes phone rotation, and (3) caps the size so later conversions
// never decode a huge image on a small shared host.
final class PhotoNormalizer
{
    public const MAX_SIDE = 2000;

    public const QUALITY = 85;

    /** @var array<string, string> */
    private const EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    /**
     * Writes a cleaned copy to the temp folder and returns its path. The caller owns the file.
     */
    public function normalize(UploadedFile $file): string
    {
        $extension = self::EXTENSIONS[(string) $file->getMimeType()] ?? null;

        if ($extension === null) {
            throw new RuntimeException('Unsupported image type.');
        }

        $target = sys_get_temp_dir().DIRECTORY_SEPARATOR.'massah-photo-'.Str::lower((string) Str::ulid()).'.'.$extension;

        // WHY: GD is forced because re-saving through GD always drops metadata. The GD driver
        // also applies the EXIF rotation while loading.
        $image = Image::useImageDriver(ImageDriver::Gd)->loadFile((string) $file->getRealPath());

        if ($image->getWidth() >= $image->getHeight()) {
            if ($image->getWidth() > self::MAX_SIDE) {
                $image->width(self::MAX_SIDE);
            }
        } elseif ($image->getHeight() > self::MAX_SIDE) {
            $image->height(self::MAX_SIDE);
        }

        $image->quality(self::QUALITY)->format($extension)->save($target);

        return $target;
    }
}
