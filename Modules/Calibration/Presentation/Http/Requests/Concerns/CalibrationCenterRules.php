<?php

declare(strict_types=1);

namespace Modules\Calibration\Presentation\Http\Requests\Concerns;

use Illuminate\Validation\Rule;

// WHY: Store and Update share the same fields. One definition means the two requests cannot drift apart.
trait CalibrationCenterRules
{
    // Phone numbers are stored in international form, e.g. +201001234567 (same as Listings and Settings).
    private const WHATSAPP_REGEX = '/^\+[1-9]\d{6,14}$/';

    private const LOGO_MAX_KB = 2048;

    /**
     * @return array<string, mixed>
     */
    protected function centerRules(): array
    {
        return [
            'name_ar' => ['required', 'string', 'max:255'],
            'name_en' => ['required', 'string', 'max:255'],
            'governorate_id' => ['required', 'integer', Rule::exists('governorates', 'id')->where('is_active', true)],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'whatsapp_number' => ['nullable', 'string', 'regex:'.self::WHATSAPP_REGEX],
            'website_url' => ['nullable', 'string', 'url:http,https', 'max:255'],
            'is_iso_17025' => ['sometimes', 'boolean'],
            // WHY: An accredited center has to say which accreditation it holds.
            'iso_accreditation_number' => ['nullable', 'required_if_accepted:is_iso_17025', 'string', 'max:100'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:65535'],
            // WHY: mimetypes reads the real file content, so a renamed .exe or an SVG is rejected.
            'logo' => [
                'nullable',
                'file',
                'mimetypes:image/jpeg,image/png,image/webp',
                'max:'.self::LOGO_MAX_KB,
                'dimensions:min_width=100,min_height=100,max_width=4000,max_height=4000',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function centerMessages(): array
    {
        $maxMb = self::LOGO_MAX_KB / 1024;

        return [
            'name_ar.required' => 'يرجى إدخال الاسم بالعربية.',
            'name_ar.max' => 'الاسم بالعربية طويل جداً.',
            'name_en.required' => 'يرجى إدخال الاسم بالإنجليزية.',
            'name_en.max' => 'الاسم بالإنجليزية طويل جداً.',
            'governorate_id.required' => 'يرجى اختيار المحافظة.',
            'governorate_id.exists' => 'المحافظة غير موجودة أو غير مفعّلة.',
            'address.max' => 'العنوان طويل جداً.',
            'phone.max' => 'رقم الهاتف طويل جداً.',
            'whatsapp_number.regex' => 'رقم واتساب يجب أن يكون بصيغة دولية، مثل ‎+201001234567.',
            'website_url.url' => 'رابط الموقع غير صالح. يجب أن يبدأ بـ https://',
            'website_url.max' => 'رابط الموقع طويل جداً.',
            'iso_accreditation_number.required_if_accepted' => 'يرجى إدخال رقم اعتماد ISO 17025.',
            'iso_accreditation_number.max' => 'رقم الاعتماد طويل جداً.',
            'sort_order.integer' => 'الترتيب يجب أن يكون رقماً.',
            'sort_order.min' => 'الترتيب غير صالح.',
            'sort_order.max' => 'الترتيب غير صالح.',
            'logo.file' => 'الملف المرفوع غير صالح.',
            'logo.uploaded' => "تعذّر رفع الشعار. تأكد أن حجمه لا يتجاوز {$maxMb} ميجابايت.",
            'logo.mimetypes' => 'الشعار يجب أن يكون بصيغة JPG أو PNG أو WebP.',
            'logo.max' => "حجم الشعار يجب ألا يتجاوز {$maxMb} ميجابايت.",
            'logo.dimensions' => 'أبعاد الشعار يجب أن تكون بين 100 و4000 بكسل.',
        ];
    }
}
