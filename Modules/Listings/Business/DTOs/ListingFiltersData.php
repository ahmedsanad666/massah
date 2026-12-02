<?php

declare(strict_types=1);

namespace Modules\Listings\Business\DTOs;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Listings\Data\Enums\DealType;
use Modules\Listings\Data\Enums\ListingDirection;
use Modules\Listings\Data\Enums\ListingStatus;
use Modules\Listings\Data\Enums\TrashedFilter;

// WHY: One typed object for every filter, so the repository never reads a loose query array.
final readonly class ListingFiltersData
{
    public function __construct(
        public ?string $search = null,
        public ?ListingStatus $status = null,
        public ?ListingDirection $direction = null,
        public ?DealType $dealType = null,
        public ?int $categoryId = null,
        public ?int $brandId = null,
        public ?int $governorateId = null,
        public TrashedFilter $trashed = TrashedFilter::Without,
    ) {}

    public static function fromRequest(FormRequest $request): self
    {
        /** @var array<string, mixed> $validated */
        $validated = $request->validated();

        $search = trim((string) ($validated['search'] ?? ''));

        return new self(
            search: $search === '' ? null : $search,
            status: self::enumOrNull(ListingStatus::class, $validated['status'] ?? null),
            direction: self::enumOrNull(ListingDirection::class, $validated['direction'] ?? null),
            dealType: self::enumOrNull(DealType::class, $validated['deal_type'] ?? null),
            categoryId: self::intOrNull($validated['category_id'] ?? null),
            brandId: self::intOrNull($validated['brand_id'] ?? null),
            governorateId: self::intOrNull($validated['governorate_id'] ?? null),
            trashed: self::enumOrNull(TrashedFilter::class, $validated['trashed'] ?? null) ?? TrashedFilter::Without,
        );
    }

    /**
     * @template T of \BackedEnum
     *
     * @param  class-string<T>  $enum
     * @return T|null
     */
    private static function enumOrNull(string $enum, mixed $value): ?\BackedEnum
    {
        if ($value === null || $value === '') {
            return null;
        }

        return $enum::tryFrom((string) $value);
    }

    private static function intOrNull(mixed $value): ?int
    {
        return $value === null || $value === '' ? null : (int) $value;
    }

    /**
     * Query-string form, used to keep filters on pagination links.
     *
     * @return array<string, string|int>
     */
    public function toQuery(): array
    {
        return array_filter([
            'search' => $this->search,
            'status' => $this->status?->value,
            'direction' => $this->direction?->value,
            'deal_type' => $this->dealType?->value,
            'category_id' => $this->categoryId,
            'brand_id' => $this->brandId,
            'governorate_id' => $this->governorateId,
            'trashed' => $this->trashed === TrashedFilter::Without ? null : $this->trashed->value,
        ], static fn (mixed $value): bool => $value !== null);
    }
}
