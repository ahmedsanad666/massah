<?php

declare(strict_types=1);

namespace Modules\Listings\Presentation\Http\Requests\Concerns;

use Modules\Listings\Data\Models\EquipmentListing;

// WHY: Creating a listing and adding photos later validate the same files. One definition
// keeps the size, type and dimension limits identical in both places.
trait ListingPhotoRules
{
    // Limits live here, in one place. Sizes are in kilobytes, dimensions in pixels.
    private const PHOTO_MAX_KB = 5120;

    private const PHOTO_MIN_SIDE = 300;

    // WHY: A cap on the decoded size, so GD never has to open a huge image on a small host.
    private const PHOTO_MAX_SIDE = 6000;

    /**
     * @return array<string, mixed>
     */
    protected function photoRules(bool $required): array
    {
        return [
            'photos' => [$required ? 'required' : 'nullable', 'array', ...($required ? ['min:1'] : []), 'max:'.EquipmentListing::PHOTO_LIMIT],
            'photos.*' => [
                'file',
                // WHY: mimetypes reads the real file content, so a renamed .exe or an SVG is rejected.
                'mimetypes:image/jpeg,image/png,image/webp',
                'max:'.self::PHOTO_MAX_KB,
                'dimensions:min_width='.self::PHOTO_MIN_SIDE.',min_height='.self::PHOTO_MIN_SIDE
                    .',max_width='.self::PHOTO_MAX_SIDE.',max_height='.self::PHOTO_MAX_SIDE,
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function photoMessages(): array
    {
        $limit = EquipmentListing::PHOTO_LIMIT;
        $maxMb = self::PHOTO_MAX_KB / 1024;
        $min = self::PHOTO_MIN_SIDE;
        $max = self::PHOTO_MAX_SIDE;

        return [
            'photos.required' => 'يرجى اختيار صورة واحدة على الأقل.',
            'photos.min' => 'يرجى اختيار صورة واحدة على الأقل.',
            'photos.max' => "الحد الأقصى {$limit} صور للإعلان.",
            'photos.array' => 'صيغة الصور غير صحيحة.',
            'photos.*.file' => 'الملف المرفوع غير صالح.',
            'photos.*.uploaded' => "تعذّر رفع الصورة. تأكد أن حجمها لا يتجاوز {$maxMb} ميجابايت.",
            'photos.*.mimetypes' => 'الصور المسموحة بصيغة JPG أو PNG أو WebP فقط.',
            'photos.*.max' => "حجم الصورة يجب ألا يتجاوز {$maxMb} ميجابايت.",
            'photos.*.dimensions' => "أبعاد الصورة يجب أن تكون بين {$min} و{$max} بكسل.",
        ];
    }
}
