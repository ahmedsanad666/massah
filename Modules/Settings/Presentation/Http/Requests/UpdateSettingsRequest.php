<?php

declare(strict_types=1);

namespace Modules\Settings\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Core\Enums\Permission;
use Modules\Settings\Data\Models\SiteSetting;

final class UpdateSettingsRequest extends FormRequest
{
    // Phone numbers are stored in international form, e.g. +201001234567.
    private const PHONE_REGEX = '/^\+[1-9]\d{6,14}$/';

    public function authorize(): bool
    {
        return $this->user('admin')?->can(Permission::SettingsEdit->value) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        // WHY: Only keys listed here reach validated(), so an unknown key sent by a
        // tampered request is dropped before the Action ever sees it.
        return [
            'site_name_ar' => ['required', 'string', 'max:120'],
            'site_name_en' => ['nullable', 'string', 'max:120'],
            'slogan_ar' => ['nullable', 'string', 'max:160'],
            'slogan_en' => ['nullable', 'string', 'max:160'],
            'address_ar' => ['nullable', 'string', 'max:255'],
            'address_en' => ['nullable', 'string', 'max:255'],

            'meta_title_ar' => ['required', 'string', 'max:70'],
            'meta_title_en' => ['nullable', 'string', 'max:70'],
            'meta_description_ar' => ['required', 'string', 'max:200'],
            'meta_description_en' => ['nullable', 'string', 'max:200'],
            'meta_keywords_ar' => ['nullable', 'string', 'max:300'],
            'meta_keywords_en' => ['nullable', 'string', 'max:300'],

            'support_email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'regex:'.self::PHONE_REGEX],
            'whatsapp_number' => ['nullable', 'string', 'regex:'.self::PHONE_REGEX],

            'facebook_url' => ['nullable', 'url:http,https', 'max:255'],
            'instagram_url' => ['nullable', 'url:http,https', 'max:255'],
            'youtube_url' => ['nullable', 'url:http,https', 'max:255'],
            'x_url' => ['nullable', 'url:http,https', 'max:255'],

            'google_analytics_id' => ['nullable', 'string', 'regex:/^(G|UA|AW)-[A-Z0-9-]{4,20}$/i'],
            'gtm_id' => ['nullable', 'string', 'regex:/^GTM-[A-Z0-9]{4,10}$/i'],
            'facebook_pixel_id' => ['nullable', 'string', 'regex:/^\d{6,20}$/'],
            'search_console_verification' => ['nullable', 'string', 'max:255', 'regex:/^[A-Za-z0-9_\-]+$/'],
            'robots_txt' => ['nullable', 'string', 'max:5000'],

            // WHY: mimetypes checks the real file content, not just the extension.
            // Sizes are in kilobytes.
            'logo' => ['nullable', 'file', 'mimetypes:'.implode(',', SiteSetting::LOGO_MIME_TYPES), 'max:2048'],
            'favicon' => ['nullable', 'file', 'mimetypes:'.implode(',', SiteSetting::FAVICON_MIME_TYPES), 'max:512'],
            'og_image' => ['nullable', 'file', 'mimetypes:'.implode(',', SiteSetting::OG_IMAGE_MIME_TYPES), 'max:4096'],

            'remove_logo' => ['sometimes', 'boolean'],
            'remove_favicon' => ['sometimes', 'boolean'],
            'remove_og_image' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'site_name_ar.required' => 'يرجى إدخال اسم الموقع بالعربية.',
            'meta_title_ar.required' => 'يرجى إدخال عنوان الصفحة (Meta Title) بالعربية.',
            'meta_description_ar.required' => 'يرجى إدخال وصف الصفحة (Meta Description) بالعربية.',
            '*.max' => 'القيمة أطول من الحد المسموح.',
            'support_email.email' => 'البريد الإلكتروني غير صالح.',
            'phone.regex' => 'رقم الهاتف غير صالح. استخدم الصيغة الدولية مثل +201001234567.',
            'whatsapp_number.regex' => 'رقم واتساب غير صالح. استخدم الصيغة الدولية مثل +201001234567.',
            '*_url.url' => 'يرجى إدخال رابط صالح يبدأ بـ https://.',
            'google_analytics_id.regex' => 'معرّف Google Analytics غير صالح، مثال: G-XXXXXXXXXX.',
            'gtm_id.regex' => 'معرّف GTM غير صالح، مثال: GTM-XXXXXXX.',
            'facebook_pixel_id.regex' => 'معرّف Facebook Pixel يجب أن يكون أرقاماً فقط.',
            'search_console_verification.regex' => 'رمز التحقق غير صالح.',
            'logo.mimetypes' => 'صيغة الشعار يجب أن تكون PNG أو JPG أو WebP أو SVG.',
            'logo.max' => 'حجم الشعار يجب ألا يتجاوز 2 ميجابايت.',
            'favicon.mimetypes' => 'صيغة الأيقونة يجب أن تكون PNG أو ICO أو SVG.',
            'favicon.max' => 'حجم الأيقونة يجب ألا يتجاوز 512 كيلوبايت.',
            'og_image.mimetypes' => 'صيغة صورة المشاركة يجب أن تكون PNG أو JPG أو WebP.',
            'og_image.max' => 'حجم صورة المشاركة يجب ألا يتجاوز 4 ميجابايت.',
        ];
    }
}
