<?php

declare(strict_types=1);

namespace Modules\Accounts\Business\DTOs;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Accounts\Data\Enums\AccountType;

// WHY: One typed object for every filter, so the repository never reads a loose query array.
final readonly class AccountFiltersData
{
    public function __construct(
        public ?string $search = null,
        public ?AccountType $accountType = null,
        public ?bool $verified = null,
        public ?bool $active = null,
    ) {}

    public static function fromRequest(FormRequest $request): self
    {
        /** @var array<string, mixed> $validated */
        $validated = $request->validated();

        $search = trim((string) ($validated['search'] ?? ''));

        return new self(
            search: $search === '' ? null : $search,
            accountType: AccountType::tryFrom((string) ($validated['account_type'] ?? '')),
            verified: match ($validated['verified'] ?? null) {
                'yes' => true,
                'no' => false,
                default => null,
            },
            active: match ($validated['active'] ?? null) {
                'active' => true,
                'inactive' => false,
                default => null,
            },
        );
    }

    /**
     * Query-string form, used to keep filters on pagination links.
     *
     * @return array<string, string>
     */
    public function toQuery(): array
    {
        return array_filter([
            'search' => $this->search,
            'account_type' => $this->accountType?->value,
            'verified' => match ($this->verified) {
                true => 'yes',
                false => 'no',
                default => null,
            },
            'active' => match ($this->active) {
                true => 'active',
                false => 'inactive',
                default => null,
            },
        ], static fn (mixed $value): bool => $value !== null);
    }
}
