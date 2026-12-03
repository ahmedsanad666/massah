<?php

declare(strict_types=1);

namespace Modules\Admins\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;
use Modules\Core\Enums\Permission;

final class StoreRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin')?->can(Permission::RolesManage->value) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            // WHY: The name is part of the role's URL, and a slash there never matches the route.
            'name' => ['required', 'string', 'max:255', 'not_regex:#/#', $this->uniqueName()],
            'permissions' => ['required', 'array', 'min:1'],
            'permissions.*' => ['required', 'string', Rule::in(Permission::values())],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'يرجى إدخال اسم الدور.',
            'name.unique' => 'هذا الدور موجود بالفعل.',
            'name.not_regex' => 'اسم الدور لا يمكن أن يحتوي على /.',
            'permissions.required' => 'يرجى اختيار صلاحية واحدة على الأقل.',
            'permissions.min' => 'يرجى اختيار صلاحية واحدة على الأقل.',
            'permissions.*.in' => 'الصلاحية غير صالحة.',
        ];
    }

    private function uniqueName(): Unique
    {
        return Rule::unique('roles', 'name')->where('guard_name', 'admin');
    }
}
