<?php

declare(strict_types=1);

namespace Modules\Catalog\Business\DTOs;

use Illuminate\Foundation\Http\FormRequest;

final readonly class CreateAccessoryData
{
    public function __construct(
        public string $nameAr,
        public string $nameEn,
        public int $sortOrder,
        public bool $isActive,
    ) {}

    public static function fromRequest(FormRequest $request): self
    {
        /** @var array<string, mixed> $validated */
        $validated = $request->validated();

        return new self(
            nameAr: trim((string) $validated['name_ar']),
            nameEn: trim((string) $validated['name_en']),
            sortOrder: (int) ($validated['sort_order'] ?? 0),
            isActive: (bool) ($validated['is_active'] ?? true),
        );
    }
}
