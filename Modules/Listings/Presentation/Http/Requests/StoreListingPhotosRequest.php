<?php

declare(strict_types=1);

namespace Modules\Listings\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Core\Enums\Permission;
use Modules\Listings\Presentation\Http\Requests\Concerns\ListingPhotoRules;

final class StoreListingPhotosRequest extends FormRequest
{
    use ListingPhotoRules;

    public function authorize(): bool
    {
        // WHY: Photos are part of editing a listing, so the edit permission covers add, remove and reorder.
        return $this->user('admin')?->can(Permission::ListingsEdit->value) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return $this->photoRules(required: true);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->photoMessages();
    }
}
