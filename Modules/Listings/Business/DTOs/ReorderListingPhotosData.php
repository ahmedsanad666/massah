<?php

declare(strict_types=1);

namespace Modules\Listings\Business\DTOs;

use Illuminate\Foundation\Http\FormRequest;

final readonly class ReorderListingPhotosData
{
    /**
     * @param  list<string>  $order  photo uuids, cover first
     */
    public function __construct(
        public array $order,
    ) {}

    public static function fromRequest(FormRequest $request): self
    {
        /** @var array<string, mixed> $validated */
        $validated = $request->validated();

        /** @var list<string> $order */
        $order = array_values(array_map('strval', (array) $validated['order']));

        return new self($order);
    }
}
