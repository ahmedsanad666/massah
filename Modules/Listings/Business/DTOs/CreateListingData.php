<?php

declare(strict_types=1);

namespace Modules\Listings\Business\DTOs;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Modules\Listings\Data\Enums\DealType;
use Modules\Listings\Data\Enums\ListingCondition;
use Modules\Listings\Data\Enums\ListingDirection;
use Modules\Listings\Data\Enums\ListingStatus;

// WHY: The owner arrives as the account's public_id (a ULID), never the internal id.
// The Action resolves it through the Accounts module.
final readonly class CreateListingData
{
    public function __construct(
        public string $accountPublicId,
        public ListingDirection $direction,
        public DealType $dealType,
        public int $categoryId,
        public ?int $brandId,
        public ?int $modelId,
        public ?string $modelOther,
        public ?string $serialNumber,
        public string $title,
        public ?string $description,
        public ?string $seoDescription,
        public ?ListingCondition $condition,
        public ?int $manufactureYear,
        public bool $hasCalibrationCertificate,
        public bool $hasWarranty,
        public int $governorateId,
        public string $whatsappNumber,
        public ListingStatus $status,
        /** @var array<int, int> accessory id => quantity */
        public array $accessories = [],
        /** @var list<UploadedFile> */
        public array $photos = [],
    ) {}

    public static function fromRequest(FormRequest $request): self
    {
        /** @var array<string, mixed> $validated */
        $validated = $request->validated();
        $modelId = self::intOrNull($validated['model_id'] ?? null);

        return new self(
            accountPublicId: (string) $validated['account_public_id'],
            direction: ListingDirection::from((string) $validated['direction']),
            dealType: DealType::from((string) $validated['deal_type']),
            categoryId: (int) $validated['category_id'],
            brandId: self::intOrNull($validated['brand_id'] ?? null),
            modelId: $modelId,
            // WHY: A picked model wins over free text, so the two never disagree.
            modelOther: $modelId === null ? self::textOrNull($validated['model_other'] ?? null) : null,
            serialNumber: self::textOrNull($validated['serial_number'] ?? null),
            title: trim((string) $validated['title']),
            description: self::textOrNull($validated['description'] ?? null),
            seoDescription: self::textOrNull($validated['seo_description'] ?? null),
            condition: self::conditionOrNull($validated['condition'] ?? null),
            manufactureYear: self::intOrNull($validated['manufacture_year'] ?? null),
            hasCalibrationCertificate: (bool) ($validated['has_calibration_certificate'] ?? false),
            hasWarranty: (bool) ($validated['has_warranty'] ?? false),
            governorateId: (int) $validated['governorate_id'],
            whatsappNumber: trim((string) $validated['whatsapp_number']),
            status: ListingStatus::from((string) $validated['status']),
            accessories: self::accessoryMap($validated['accessories'] ?? []),
            photos: AddListingPhotosData::onlyFiles($validated['photos'] ?? []),
        );
    }

    /**
     * @return array<int, int> accessory id => quantity
     */
    private static function accessoryMap(mixed $rows): array
    {
        $map = [];

        if (! is_array($rows)) {
            return $map;
        }

        foreach ($rows as $row) {
            if (is_array($row) && isset($row['id'])) {
                $map[(int) $row['id']] = (int) ($row['quantity'] ?? 1);
            }
        }

        return $map;
    }

    private static function intOrNull(mixed $value): ?int
    {
        return $value === null || $value === '' ? null : (int) $value;
    }

    private static function textOrNull(mixed $value): ?string
    {
        $text = trim((string) ($value ?? ''));

        return $text === '' ? null : $text;
    }

    private static function conditionOrNull(mixed $value): ?ListingCondition
    {
        return $value === null || $value === '' ? null : ListingCondition::from((string) $value);
    }
}
