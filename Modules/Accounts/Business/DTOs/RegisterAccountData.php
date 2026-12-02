<?php

declare(strict_types=1);

namespace Modules\Accounts\Business\DTOs;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Accounts\Data\Enums\AccountType;

final readonly class RegisterAccountData
{
    public function __construct(
        public AccountType $accountType,
        public string $email,
        public string $password,
        public ?string $fullName,
        public ?string $professionalTitle,
        public ?int $governorateId,
        public ?string $whatsappNumber,
        public ?string $organizationName,
        public ?int $organizationTypeId,
        public ?string $about,
        public ?string $addressText,
        public ?string $websiteUrl,
    ) {}

    public static function fromRequest(FormRequest $request): self
    {
        /** @var array<string, mixed> $validated */
        $validated = $request->validated();

        return new self(
            accountType: AccountType::from((string) $validated['account_type']),
            email: mb_strtolower(trim((string) $validated['email'])),
            password: (string) $validated['password'],
            fullName: self::nullableString($validated['full_name'] ?? null),
            professionalTitle: self::nullableString($validated['professional_title'] ?? null),
            governorateId: self::nullableInt($validated['governorate_id'] ?? null),
            whatsappNumber: self::nullableString($validated['whatsapp_number'] ?? null),
            organizationName: self::nullableString($validated['name'] ?? null),
            organizationTypeId: self::nullableInt($validated['organization_type_id'] ?? null),
            about: self::nullableString($validated['about'] ?? null),
            addressText: self::nullableString($validated['address_text'] ?? null),
            websiteUrl: self::nullableString($validated['website_url'] ?? null),
        );
    }

    private static function nullableString(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }

    private static function nullableInt(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (int) $value;
    }
}
