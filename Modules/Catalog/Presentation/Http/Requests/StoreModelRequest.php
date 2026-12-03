<?php

declare(strict_types=1);

namespace Modules\Catalog\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Core\Enums\Permission;

final class StoreModelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin')?->can(Permission::ModelsCreate->value) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'brand_id' => ['required', 'integer', Rule::exists('equipment_brands', 'id')->where('is_active', true)],
            'category_id' => ['required', 'integer', Rule::exists('equipment_categories', 'id')->where('is_active', true)],
            // WHY: A model name only has to be unique inside its brand ("TS07" can exist under two brands).
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('equipment_models', 'name')->where('brand_id', $this->input('brand_id')),
            ],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'brand_id.required' => 'يرجى اختيار الماركة.',
            'brand_id.exists' => 'الماركة غير موجودة أو غير مفعّلة.',
            'category_id.required' => 'يرجى اختيار التصنيف.',
            'category_id.exists' => 'التصنيف غير موجود أو غير مفعّل.',
            'name.required' => 'يرجى إدخال اسم الموديل.',
            'name.max' => 'اسم الموديل طويل جداً.',
            'name.unique' => 'هذا الموديل موجود بالفعل لنفس الماركة.',
        ];
    }
}
