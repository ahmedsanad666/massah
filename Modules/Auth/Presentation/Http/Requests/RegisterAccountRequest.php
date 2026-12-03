<?php

declare(strict_types=1);

namespace Modules\Auth\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Accounts\Data\Enums\AccountType;

final class RegisterAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'account_type' => ['required', Rule::enum(AccountType::class)],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:accounts,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'terms' => ['accepted'],
            'full_name' => ['required_if:account_type,individual', 'nullable', 'string', 'max:255'],
            'professional_title' => ['nullable', 'string', 'max:255'],
            'name' => ['required_if:account_type,organization', 'nullable', 'string', 'max:255'],
            'organization_type_id' => [
                'required_if:account_type,organization',
                'nullable',
                'integer',
                // WHY: listActive() hides inactive types from the dropdown. This stops a posted id from bypassing that.
                Rule::exists('organization_types', 'id')->where('is_active', true),
            ],
            'governorate_id' => [
                Rule::requiredIf(fn (): bool => $this->input('account_type') === AccountType::Organization->value),
                'nullable',
                'integer',
                'exists:governorates,id',
            ],
            'about' => ['nullable', 'string', 'max:5000'],
            'address_text' => ['required_if:account_type,organization', 'nullable', 'string', 'max:255'],
            'website_url' => ['nullable', 'string', 'url', 'max:255'],
            'whatsapp_number' => ['nullable', 'string', 'max:20'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'account_type.required' => 'يرجى اختيار نوع الحساب.',
            'account_type.enum' => 'نوع الحساب غير صالح.',
            'email.required' => 'يرجى إدخال البريد الإلكتروني.',
            'email.email' => 'يرجى إدخال بريد إلكتروني صحيح.',
            'email.unique' => 'هذا البريد الإلكتروني مستخدم بالفعل.',
            'password.required' => 'يرجى إدخال كلمة المرور.',
            'password.min' => 'كلمة المرور يجب أن تكون 8 أحرف على الأقل.',
            'password.confirmed' => 'كلمتا المرور غير متطابقتين.',
            'terms.accepted' => 'يجب الموافقة على الشروط للمتابعة.',
            'full_name.required_if' => 'يرجى إدخال الاسم الكامل.',
            'name.required_if' => 'يرجى إدخال اسم الشركة.',
            'organization_type_id.required_if' => 'يرجى اختيار نوع الشركة.',
            'organization_type_id.exists' => 'نوع الشركة غير صالح.',
            'address_text.required_if' => 'يرجى إدخال العنوان.',
            'governorate_id.required' => 'يرجى اختيار المحافظة.',
            'governorate_id.exists' => 'المحافظة غير صالحة.',
            'website_url.url' => 'يرجى إدخال رابط موقع إلكتروني صحيح.',
        ];
    }
}
