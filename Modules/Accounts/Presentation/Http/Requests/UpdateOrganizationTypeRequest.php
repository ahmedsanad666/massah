<?php

declare(strict_types=1);

namespace Modules\Accounts\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Accounts\Data\Models\OrganizationType;
use Modules\Core\Enums\Permission;

final class UpdateOrganizationTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin')?->can(Permission::OrganizationTypesEdit->value) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $type = $this->route('organizationType');
        $id = $type instanceof OrganizationType ? $type->id : null;

        return [
            // WHY: Ignore the type being edited, so saving without renaming is not a duplicate.
            'name_ar' => [
                'required',
                'string',
                'max:255',
                Rule::unique('organization_types', 'name_ar')->ignore($id),
            ],
            'name_en' => [
                'required',
                'string',
                'max:255',
                Rule::unique('organization_types', 'name_en')->ignore($id),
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
            'name_ar.required' => 'يرجى إدخال الاسم بالعربية.',
            'name_ar.max' => 'الاسم بالعربية طويل جداً.',
            'name_ar.unique' => 'هذا الاسم العربي مستخدم بالفعل.',
            'name_en.required' => 'يرجى إدخال الاسم بالإنجليزية.',
            'name_en.max' => 'الاسم بالإنجليزية طويل جداً.',
            'name_en.unique' => 'هذا الاسم الإنجليزي مستخدم بالفعل.',
            'is_active.required' => 'يرجى تحديد حالة النوع.',
        ];
    }
}
