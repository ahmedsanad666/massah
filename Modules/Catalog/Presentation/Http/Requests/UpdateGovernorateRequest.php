<?php

declare(strict_types=1);

namespace Modules\Catalog\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Catalog\Data\Models\Governorate;
use Modules\Core\Enums\Permission;

final class UpdateGovernorateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin')?->can(Permission::GovernoratesEdit->value) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $governorate = $this->route('governorate');
        $ignoreId = $governorate instanceof Governorate ? $governorate->id : null;

        return [
            // WHY: ignore the row being edited, so saving without renaming is not a duplicate.
            'name_ar' => ['required', 'string', 'max:255', Rule::unique('governorates', 'name_ar')->ignore($ignoreId)],
            'name_en' => ['required', 'string', 'max:255', Rule::unique('governorates', 'name_en')->ignore($ignoreId)],
            'is_active' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name_ar.required' => 'يرجى إدخال اسم المحافظة بالعربية.',
            'name_ar.max' => 'الاسم بالعربية طويل جداً.',
            'name_ar.unique' => 'هذه المحافظة موجودة بالفعل.',
            'name_en.required' => 'يرجى إدخال اسم المحافظة بالإنجليزية.',
            'name_en.max' => 'الاسم بالإنجليزية طويل جداً.',
            'name_en.unique' => 'هذا الاسم بالإنجليزية موجود بالفعل.',
            'is_active.required' => 'يرجى تحديد حالة المحافظة.',
        ];
    }
}
