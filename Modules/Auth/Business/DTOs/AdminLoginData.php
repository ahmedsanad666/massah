<?php

declare(strict_types=1);

namespace Modules\Auth\Business\DTOs;

use Modules\Auth\Presentation\Http\Requests\AdminLoginRequest;

final readonly class AdminLoginData
{
    public function __construct(
        public string $email,
        public string $password,
        public string $ipAddress,
    ) {}

    public static function fromRequest(AdminLoginRequest $request): self
    {
        /** @var array{email: string, password: string} $validated */
        $validated = $request->validated();

        return new self(
            email: mb_strtolower(trim($validated['email'])),
            password: $validated['password'],
            ipAddress: (string) ($request->ip() ?? 'unknown'),
        );
    }

    public function throttleKey(): string
    {
        return 'admin-login:'.sha1($this->email.'|'.$this->ipAddress);
    }
}
