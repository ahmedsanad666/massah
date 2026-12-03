<?php

declare(strict_types=1);

namespace Modules\Admins\Business\DTOs;

use Illuminate\Foundation\Http\FormRequest;

final readonly class UpdateAdminData
{
    /**
     * @param  list<string>  $roles
     */
    public function __construct(
        public string $name,
        public string $email,
        public ?string $password,
        public bool $isActive,
        public array $roles,
    ) {}

    public static function fromRequest(FormRequest $request): self
    {
        /** @var array<string, mixed> $validated */
        $validated = $request->validated();
        $password = $validated['password'] ?? null;

        return new self(
            name: trim((string) $validated['name']),
            email: trim((string) $validated['email']),
            password: is_string($password) && $password !== '' ? $password : null,
            isActive: (bool) $validated['is_active'],
            roles: self::roles($validated['roles'] ?? []),
        );
    }

    /**
     * @return list<string>
     */
    private static function roles(mixed $roles): array
    {
        if (! is_array($roles)) {
            return [];
        }

        return array_values(array_map(strval(...), $roles));
    }
}
