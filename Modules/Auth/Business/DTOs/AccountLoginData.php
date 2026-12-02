<?php

declare(strict_types=1);

namespace Modules\Auth\Business\DTOs;

use Modules\Auth\Presentation\Http\Requests\AccountLoginRequest;

final readonly class AccountLoginData
{
    public function __construct(
        public string $email,
        public string $password,
        public string $ipAddress,
    ) {}

    public static function fromRequest(AccountLoginRequest $request): self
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
        return 'account-login:'.$this->email.'|'.$this->ipAddress;
    }
}
