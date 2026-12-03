<?php

declare(strict_types=1);

namespace Modules\Catalog\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Catalog\Data\Models\EquipmentModel;
use Modules\Core\Enums\Permission;

final class UpdateModelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin')?->can(Permission::ModelsEdit->value) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $model = $this->route('model');

        return [
            'brand_id' => ['required', 'integer', Rule::exists('equipment_brands', 'id')],
            'category_id' => ['required', 'integer', Rule::exists('equipment_categories', 'id')],
            // WHY: ignore the model being edited, so saving without renaming is not a duplicate.
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('equipment_models', 'name')
                    ->where('brand_id', $this->input('brand_id'))
                    ->ignore($model instanceof EquipmentModel ? $model->id : null),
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
            'brand_id.required' => 'يرجى اختيار الماركة.',
            'brand_id.exists' => 'الماركة غير موجودة.',
            'category_id.required' => 'يرجى اختيار التصنيف.',
            'category_id.exists' => 'التصنيف غير موجود.',
            'name.required' => 'يرجى إدخال اسم الموديل.',
            'name.max' => 'اسم الموديل طويل جداً.',
            'name.unique' => 'هذا الموديل موجود بالفعل لنفس الماركة.',
            'is_active.required' => 'يرجى تحديد حالة الموديل.',
        ];
    }
}
