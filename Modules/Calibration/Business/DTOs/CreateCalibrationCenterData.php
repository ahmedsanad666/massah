<?php

declare(strict_types=1);

namespace Modules\Calibration\Business\DTOs;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

// WHY: A typed DTO means the Action never reads a loose array from the request.
final readonly class CreateCalibrationCenterData
{
    public function __construct(
        public string $nameAr,
        public string $nameEn,
        public int $governorateId,
        public ?string $address,
        public ?string $phone,
        public ?string $whatsappNumber,
        public ?string $websiteUrl,
        public bool $isIso17025,
        public ?string $isoAccreditationNumber,
        public bool $isActive,
        public int $sortOrder,
        public ?UploadedFile $logo = null,
    ) {}

    public static function fromRequest(FormRequest $request): self
    {
        /** @var array<string, mixed> $validated */
        $validated = $request->validated();
        $isIso = (bool) ($validated['is_iso_17025'] ?? false);
        $logo = $validated['logo'] ?? null;

        return new self(
            nameAr: trim((string) $validated['name_ar']),
            nameEn: trim((string) $validated['name_en']),
            governorateId: (int) $validated['governorate_id'],
            address: self::textOrNull($validated['address'] ?? null),
            phone: self::textOrNull($validated['phone'] ?? null),
            whatsappNumber: self::textOrNull($validated['whatsapp_number'] ?? null),
            websiteUrl: self::textOrNull($validated['website_url'] ?? null),
            isIso17025: $isIso,
            // WHY: An accreditation number only means something for an accredited center.
            isoAccreditationNumber: $isIso ? self::textOrNull($validated['iso_accreditation_number'] ?? null) : null,
            isActive: (bool) ($validated['is_active'] ?? true),
            sortOrder: (int) ($validated['sort_order'] ?? 0),
            logo: $logo instanceof UploadedFile ? $logo : null,
        );
    }

    private static function textOrNull(mixed $value): ?string
    {
        $text = trim((string) ($value ?? ''));

        return $text === '' ? null : $text;
    }
}
