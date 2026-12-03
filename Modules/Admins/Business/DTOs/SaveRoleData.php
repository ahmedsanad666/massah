<?php

declare(strict_types=1);

namespace Modules\Admins\Business\DTOs;

use Illuminate\Foundation\Http\FormRequest;

// WHY: Create and update send the same two fields, so one DTO serves both actions.
final readonly class SaveRoleData
{
    /**
     * @param  list<string>  $permissions
     */
    public function __construct(
        public string $name,
        public array $permissions,
    ) {}

    public static function fromRequest(FormRequest $request): self
    {
        /** @var array<string, mixed> $validated */
        $validated = $request->validated();

        return new self(
            name: trim((string) $validated['name']),
            permissions: self::permissions($validated['permissions'] ?? []),
        );
    }

    /**
     * @return list<string>
     */
    private static function permissions(mixed $permissions): array
    {
        if (! is_array($permissions)) {
            return [];
        }

        return array_values(array_map(strval(...), $permissions));
    }
}
