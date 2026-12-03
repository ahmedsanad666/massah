<?php

declare(strict_types=1);

namespace Modules\Listings\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Core\Enums\Permission;
use Modules\Listings\Data\Models\EquipmentListing;
use Modules\Listings\Presentation\Http\Requests\Concerns\ListingContentRules;

final class UpdateListingRequest extends FormRequest
{
    use ListingContentRules;

    public function authorize(): bool
    {
        return $this->user('admin')?->can(Permission::ListingsEdit->value) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        // WHY: No owner and no status. validated() drops them even if a tampered request sends them.
        $listing = $this->route('listing');

        return $this->contentRules($listing instanceof EquipmentListing ? $listing : null);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->contentMessages();
    }
}
