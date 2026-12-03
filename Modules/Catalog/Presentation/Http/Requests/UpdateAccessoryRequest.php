<?php

declare(strict_types=1);

namespace Modules\Catalog\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Catalog\Data\Models\Accessory;
use Modules\Core\Enums\Permission;

final class UpdateAccessoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin')?->can(Permission::AccessoriesEdit->value) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $accessory = $this->route('accessory');
        $ignoreId = $accessory instanceof Accessory ? $accessory->id : null;

        return [
            'name_ar' => ['required', 'string', 'max:255', Rule::unique('accessories', 'name_ar')->ignore($ignoreId)],
            'name_en' => ['required', 'string', 'max:255', Rule::unique('accessories', 'name_en')->ignore($ignoreId)],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:65535'],
            'is_active' => ['required', 'boolean'],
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
            'is_active.required' => 'يرجى تحديد حالة الملحق.',
        ];
    }
}
