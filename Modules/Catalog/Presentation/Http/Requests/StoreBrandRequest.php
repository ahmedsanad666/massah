<?php

declare(strict_types=1);

namespace Modules\Catalog\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Core\Enums\Permission;

final class StoreBrandRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin')?->can(Permission::BrandsCreate->value) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('equipment_brands', 'name')],
            'is_active' => ['sometimes', 'boolean'],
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
        ];
    }
}
