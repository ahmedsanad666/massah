<?php

declare(strict_types=1);

namespace Modules\Catalog\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Catalog\Data\Models\EquipmentBrand;
use Modules\Core\Enums\Permission;

final class UpdateBrandRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin')?->can(Permission::BrandsEdit->value) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $brand = $this->route('brand');

        return [
            // WHY: ignore the brand being edited, so saving without renaming is not a duplicate.
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('equipment_brands', 'name')
                    ->ignore($brand instanceof EquipmentBrand ? $brand->id : null),
            ],
            'is_active' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'يرجى إدخال اسم الماركة.',
            'name.max' => 'اسم الماركة طويل جداً.',
            'name.unique' => 'هذه الماركة موجودة بالفعل.',
            'is_active.required' => 'يرجى تحديد حالة الماركة.',
        ];
    }
}
