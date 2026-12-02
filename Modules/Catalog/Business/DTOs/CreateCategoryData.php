<?php

declare(strict_types=1);

namespace Modules\Catalog\Business\DTOs;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Catalog\Data\Enums\CategoryIcon;

final readonly class CreateCategoryData
{
    public function __construct(
        public string $nameAr,
        public string $nameEn,
        public ?int $parentId,
        public int $sortOrder,
        public bool $isActive,
        public CategoryIcon $icon,
    ) {}

    public static function fromRequest(FormRequest $request): self
    {
        /** @var array<string, mixed> $validated */
        $validated = $request->validated();

        return new self(
            nameAr: trim((string) $validated['name_ar']),
            nameEn: trim((string) $validated['name_en']),
            parentId: self::nullableInt($validated['parent_id'] ?? null),
            sortOrder: (int) ($validated['sort_order'] ?? 0),
            isActive: (bool) ($validated['is_active'] ?? true),
            icon: CategoryIcon::from((string) $validated['icon']),
        );
    }

    private static function nullableInt(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (int) $value;
    }
}
