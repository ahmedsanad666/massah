<?php

declare(strict_types=1);

namespace Modules\Listings\Presentation\Http\Requests\Concerns;

use Illuminate\Validation\Rule;
use Modules\Listings\Data\Enums\DealType;
use Modules\Listings\Data\Enums\ListingCondition;
use Modules\Listings\Data\Enums\ListingDirection;

// WHY: Store and Update share the same content fields. One definition means the two
// requests cannot drift apart when a rule changes.
trait ListingContentRules
{
    // Phone numbers are stored in international form, e.g. +201001234567 (same as Settings).
    private const WHATSAPP_REGEX = '/^\+[1-9]\d{6,14}$/';

    /**
     * @return array<string, mixed>
     */
    protected function contentRules(): array
    {
        return [
            'direction' => ['required', Rule::enum(ListingDirection::class)],
            'deal_type' => ['required', Rule::enum(DealType::class)],
            // WHY: Only active lookup rows can be chosen, so a listing never points at a hidden category.
            'category_id' => ['required', 'integer', Rule::exists('equipment_categories', 'id')->where('is_active', true)],
            'brand_id' => ['nullable', 'integer', Rule::exists('equipment_brands', 'id')->where('is_active', true)],
            'model_name' => ['nullable', 'string', 'max:255'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'seo_description' => ['nullable', 'string', 'max:300'],
            'condition' => ['nullable', Rule::enum(ListingCondition::class)],
            'manufacture_year' => ['nullable', 'integer', 'min:1950', 'max:'.((int) date('Y') + 1)],
            'governorate_id' => ['required', 'integer', Rule::exists('governorates', 'id')->where('is_active', true)],
            'whatsapp_number' => ['required', 'string', 'regex:'.self::WHATSAPP_REGEX],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function contentMessages(): array
    {
        return [
            'direction.required' => 'يرجى تحديد نوع الإعلان (عرض أو طلب).',
            'deal_type.required' => 'يرجى تحديد نوع الصفقة (بيع أو إيجار).',
            'category_id.required' => 'يرجى اختيار التصنيف.',
            'category_id.exists' => 'التصنيف غير موجود أو غير مفعّل.',
            'brand_id.exists' => 'الماركة غير موجودة أو غير مفعّلة.',
            'title.required' => 'يرجى إدخال عنوان الإعلان.',
            'title.max' => 'عنوان الإعلان طويل جداً.',
            'description.max' => 'وصف الإعلان طويل جداً.',
            'seo_description.max' => 'وصف محركات البحث لا يجب أن يتجاوز 300 حرف.',
            'manufacture_year.integer' => 'سنة الصنع يجب أن تكون رقماً.',
            'manufacture_year.min' => 'سنة الصنع غير صالحة.',
            'manufacture_year.max' => 'سنة الصنع غير صالحة.',
            'governorate_id.required' => 'يرجى اختيار المحافظة.',
            'governorate_id.exists' => 'المحافظة غير موجودة أو غير مفعّلة.',
            'whatsapp_number.required' => 'يرجى إدخال رقم واتساب.',
            'whatsapp_number.regex' => 'رقم واتساب يجب أن يكون بصيغة دولية، مثل ‎+201001234567.',
        ];
    }
}
