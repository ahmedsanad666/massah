<?php

declare(strict_types=1);

namespace Modules\Settings\Business\DTOs;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Modules\Settings\Data\Enums\SettingKey;

// WHY: A typed DTO fixes the shape once (text values, new files, files to remove),
// so the Action never has to guess what the request array contains.
final readonly class UpdateSettingsData
{
    /**
     * @param  array<string, string|null>  $values  setting key => trimmed text, null when blank
     * @param  array<string, UploadedFile>  $files  media key => new file
     * @param  list<string>  $removeMedia  media keys whose file must be cleared
     */
    public function __construct(
        public array $values,
        public array $files,
        public array $removeMedia,
    ) {}

    public static function fromRequest(FormRequest $request): self
    {
        /** @var array<string, mixed> $validated */
        $validated = $request->validated();

        $values = [];
        foreach (SettingKey::textKeys() as $key) {
            if (! array_key_exists($key->value, $validated)) {
                continue;
            }

            $values[$key->value] = self::cleanText($validated[$key->value]);
        }

        $files = [];
        $removeMedia = [];
        foreach (SettingKey::mediaKeys() as $key) {
            $file = $request->file($key->value);

            if ($file instanceof UploadedFile) {
                $files[$key->value] = $file;

                continue;
            }

            if (filter_var($validated['remove_'.$key->value] ?? false, FILTER_VALIDATE_BOOLEAN)) {
                $removeMedia[] = $key->value;
            }
        }

        return new self($values, $files, $removeMedia);
    }

    private static function cleanText(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }
}
