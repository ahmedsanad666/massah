<?php

declare(strict_types=1);

namespace Modules\Catalog\Business\DTOs;

use Illuminate\Foundation\Http\FormRequest;

// WHY: A typed DTO means the Action never reads a loose array from the request.
// The slug is absent on purpose: it is the seeder key and the public URL, so a rename must not move it.
final readonly class UpdateGovernorateData
{
    public function __construct(
        public string $nameAr,
        public string $nameEn,
        public bool $isActive,
    ) {}

    public static function fromRequest(FormRequest $request): self
    {
        /** @var array<string, mixed> $validated */
        $validated = $request->validated();

        return new self(
            nameAr: trim((string) $validated['name_ar']),
            nameEn: trim((string) $validated['name_en']),
            isActive: (bool) $validated['is_active'],
        );
    }
}
