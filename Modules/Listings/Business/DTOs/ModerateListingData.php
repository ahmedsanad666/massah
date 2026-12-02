<?php

declare(strict_types=1);

namespace Modules\Listings\Business\DTOs;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Listings\Data\Enums\ListingStatus;

final readonly class ModerateListingData
{
    public function __construct(
        public ListingStatus $status,
        public ?string $note,
        public int $adminId,
    ) {}

    public static function fromRequest(FormRequest $request): self
    {
        /** @var array<string, mixed> $validated */
        $validated = $request->validated();

        $note = trim((string) ($validated['moderation_note'] ?? ''));

        return new self(
            status: ListingStatus::from((string) $validated['status']),
            note: $note === '' ? null : $note,
            // WHY: The acting admin comes from the session, never from the request body.
            adminId: (int) $request->user('admin')?->getKey(),
        );
    }
}
