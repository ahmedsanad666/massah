<?php

declare(strict_types=1);

namespace Modules\Listings\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Core\Enums\Permission;
use Modules\Listings\Data\Enums\ListingStatus;
use Modules\Listings\Presentation\Http\Requests\Concerns\ListingContentRules;
use Modules\Listings\Presentation\Http\Requests\Concerns\ListingPhotoRules;

final class StoreListingRequest extends FormRequest
{
    use ListingContentRules;
    use ListingPhotoRules;

    public function authorize(): bool
    {
        return $this->user('admin')?->can(Permission::ListingsCreate->value) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            // WHY: The owner is sent as the account's public_id. The internal id never leaves the server.
            'account_public_id' => [
                'required',
                'string',
                Rule::exists('accounts', 'public_id')
                    ->where('is_active', true)
                    ->whereNull('deleted_at'),
            ],
            'status' => ['required', Rule::enum(ListingStatus::class)],
            ...$this->contentRules(),
            // WHY: Photos are optional at creation. The same files can also be added later from the edit page.
            ...$this->photoRules(required: false),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'account_public_id.required' => 'يرجى اختيار صاحب الإعلان.',
            'account_public_id.exists' => 'الحساب غير موجود أو غير مفعّل.',
            'status.required' => 'يرجى تحديد حالة الإعلان.',
            ...$this->contentMessages(),
            ...$this->photoMessages(),
        ];
    }
}
