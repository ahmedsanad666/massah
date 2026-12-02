<?php

declare(strict_types=1);

namespace Modules\Listings\Business\DTOs;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

final readonly class AddListingPhotosData
{
    /**
     * @param  list<UploadedFile>  $files
     */
    public function __construct(
        public array $files,
    ) {}

    public static function fromRequest(FormRequest $request): self
    {
        /** @var array<string, mixed> $validated */
        $validated = $request->validated();

        return new self(self::onlyFiles($validated['photos'] ?? []));
    }

    /**
     * @return list<UploadedFile>
     */
    public static function onlyFiles(mixed $files): array
    {
        if (! is_array($files)) {
            return [];
        }

        return array_values(array_filter($files, fn (mixed $file): bool => $file instanceof UploadedFile));
    }
}
