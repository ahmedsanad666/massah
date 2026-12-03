<?php

declare(strict_types=1);

namespace Modules\Catalog\Business\DTOs;

use Illuminate\Foundation\Http\FormRequest;

final readonly class UpdateModelData
{
    public function __construct(
        public int $brandId,
        public int $categoryId,
        public string $name,
        public bool $isActive,
    ) {}

    public static function fromRequest(FormRequest $request): self
    {
        /** @var array<string, mixed> $validated */
        $validated = $request->validated();

        return new self(
            brandId: (int) $validated['brand_id'],
            categoryId: (int) $validated['category_id'],
            name: trim((string) $validated['name']),
            isActive: (bool) $validated['is_active'],
        );
    }
}
