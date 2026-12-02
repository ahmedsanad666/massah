<?php

declare(strict_types=1);

namespace Modules\Catalog\Business\DTOs;

use Illuminate\Foundation\Http\FormRequest;

// WHY: A typed DTO means the Action never reads a loose array from the request.
final readonly class CreateBrandData
{
    public function __construct(
        public string $name,
        public bool $isActive,
    ) {}

    public static function fromRequest(FormRequest $request): self
    {
        /** @var array<string, mixed> $validated */
        $validated = $request->validated();

        return new self(
            name: trim((string) $validated['name']),
            isActive: (bool) ($validated['is_active'] ?? true),
        );
    }
}
