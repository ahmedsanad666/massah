<?php

declare(strict_types=1);

namespace Modules\Catalog\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Catalog\Data\Enums\CategoryIcon;
use Modules\Core\Enums\Permission;

final class UpdateCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin')?->can(Permission::CategoriesEdit->value) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name_ar' => ['required', 'string', 'max:255'],
            'name_en' => ['required', 'string', 'max:255'],
            'parent_id' => ['nullable', 'integer', 'exists:equipment_categories,id'],
            'sort_order' => ['required', 'integer', 'min:0'],
            'is_active' => ['required', 'boolean'],
            'icon' => ['required', Rule::enum(CategoryIcon::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name_ar.required' => 'يرجى إدخال اسم التصنيف بالعربية.',
            'name_en.required' => 'يرجى إدخال اسم التصنيف بالإنجليزية.',
            'parent_id.exists' => 'التصنيف الأب غير موجود.',
            'sort_order.required' => 'يرجى إدخال ترتيب التصنيف.',
            'sort_order.min' => 'ترتيب التصنيف لا يمكن أن يكون سالباً.',
            'is_active.required' => 'يرجى تحديد حالة التصنيف.',
            'icon.required' => 'يرجى اختيار أيقونة التصنيف.',
            'icon.enum' => 'أيقونة التصنيف غير صالحة.',
        ];
    }
}
