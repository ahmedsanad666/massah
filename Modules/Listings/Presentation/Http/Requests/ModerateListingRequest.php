<?php

declare(strict_types=1);

namespace Modules\Listings\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Core\Enums\Permission;
use Modules\Listings\Data\Enums\ListingStatus;

final class ModerateListingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin')?->can(Permission::ListingsModerate->value) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(ListingStatus::class)],
            // WHY: "note required when hiding" is a business rule, so ModerateListingAction enforces it.
            'moderation_note' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.required' => 'يرجى تحديد حالة الإعلان.',
            'moderation_note.max' => 'ملاحظة الإشراف طويلة جداً.',
        ];
    }
}
