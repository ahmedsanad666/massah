<?php

declare(strict_types=1);

namespace Modules\Listings\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Core\Enums\Permission;
use Modules\Listings\Data\Models\EquipmentListing;

final class ReorderListingPhotosRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin')?->can(Permission::ListingsEdit->value) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            // WHY: Only the shape is checked here. "Exactly the current photos" is a business rule in the Action.
            'order' => ['required', 'array', 'min:1', 'max:'.EquipmentListing::PHOTO_LIMIT],
            'order.*' => ['required', 'string', 'max:64'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'order.required' => 'ترتيب الصور غير صحيح. حدّث الصفحة وحاول مرة أخرى.',
            'order.array' => 'ترتيب الصور غير صحيح. حدّث الصفحة وحاول مرة أخرى.',
            'order.min' => 'ترتيب الصور غير صحيح. حدّث الصفحة وحاول مرة أخرى.',
            'order.max' => 'ترتيب الصور غير صحيح. حدّث الصفحة وحاول مرة أخرى.',
            'order.*.required' => 'ترتيب الصور غير صحيح. حدّث الصفحة وحاول مرة أخرى.',
            'order.*.string' => 'ترتيب الصور غير صحيح. حدّث الصفحة وحاول مرة أخرى.',
            'order.*.max' => 'ترتيب الصور غير صحيح. حدّث الصفحة وحاول مرة أخرى.',
        ];
    }
}
