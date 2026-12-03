<?php

declare(strict_types=1);

namespace Modules\Catalog\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Core\Enums\Permission;

final class StoreAccessoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin')?->can(Permission::AccessoriesCreate->value) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name_ar' => ['required', 'string', 'max:255', Rule::unique('accessories', 'name_ar')],
            'name_en' => ['required', 'string', 'max:255', Rule::unique('accessories', 'name_en')],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:65535'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name_ar.required' => 'يرجى إدخال الاسم بالعربية.',
            'name_ar.max' => 'الاسم بالعربية طويل جداً.',
            'name_ar.unique' => 'هذا الملحق موجود بالفعل.',
            'name_en.required' => 'يرجى إدخال الاسم بالإنجليزية.',
            'name_en.max' => 'الاسم بالإنجليزية طويل جداً.',
            'name_en.unique' => 'هذا الملحق موجود بالفعل.',
            'sort_order.integer' => 'الترتيب يجب أن يكون رقماً.',
            'sort_order.min' => 'الترتيب غير صالح.',
            'sort_order.max' => 'الترتيب غير صالح.',
        ];
    }
}
