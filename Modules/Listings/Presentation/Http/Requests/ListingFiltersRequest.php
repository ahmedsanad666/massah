<?php

declare(strict_types=1);

namespace Modules\Listings\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Core\Enums\Permission;
use Modules\Listings\Data\Enums\DealType;
use Modules\Listings\Data\Enums\ListingDirection;
use Modules\Listings\Data\Enums\ListingStatus;
use Modules\Listings\Data\Enums\TrashedFilter;

final class ListingFiltersRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin')?->can(Permission::ListingsView->value) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum(ListingStatus::class)],
            'direction' => ['nullable', Rule::enum(ListingDirection::class)],
            'deal_type' => ['nullable', Rule::enum(DealType::class)],
            'category_id' => ['nullable', 'integer'],
            'brand_id' => ['nullable', 'integer'],
            'governorate_id' => ['nullable', 'integer'],
            'trashed' => ['nullable', Rule::enum(TrashedFilter::class)],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
