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
        public ?string $modelName,
        public string $title,
        public ?string $description,
        public ?string $seoDescription,
        public ?ListingCondition $condition,
        public ?int $manufactureYear,
        public int $governorateId,
        public string $whatsappNumber,
        public ListingStatus $status,
        /** @var list<UploadedFile> */
        public array $photos = [],
    ) {}

    public static function fromRequest(FormRequest $request): self
    {
        /** @var array<string, mixed> $validated */
        $validated = $request->validated();

        return new self(
            accountPublicId: (string) $validated['account_public_id'],
            direction: ListingDirection::from((string) $validated['direction']),
            dealType: DealType::from((string) $validated['deal_type']),
            categoryId: (int) $validated['category_id'],
            brandId: self::intOrNull($validated['brand_id'] ?? null),
            modelName: self::textOrNull($validated['model_name'] ?? null),
            title: trim((string) $validated['title']),
            description: self::textOrNull($validated['description'] ?? null),
            seoDescription: self::textOrNull($validated['seo_description'] ?? null),
            condition: self::conditionOrNull($validated['condition'] ?? null),
            manufactureYear: self::intOrNull($validated['manufacture_year'] ?? null),
            governorateId: (int) $validated['governorate_id'],
            whatsappNumber: trim((string) $validated['whatsapp_number']),
            status: ListingStatus::from((string) $validated['status']),
            photos: AddListingPhotosData::onlyFiles($validated['photos'] ?? []),
        );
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
