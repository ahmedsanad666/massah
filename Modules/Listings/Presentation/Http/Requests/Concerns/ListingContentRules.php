<?php

declare(strict_types=1);

namespace Modules\Listings\Presentation\Http\Requests\Concerns;

use Illuminate\Database\Query\Builder;
use Illuminate\Validation\Rule;
use Modules\Listings\Data\Enums\DealType;
use Modules\Listings\Data\Enums\ListingCondition;
use Modules\Listings\Data\Enums\ListingDirection;
use Modules\Listings\Data\Models\EquipmentListing;

// WHY: Store and Update share the same content fields. One definition means the two
// requests cannot drift apart when a rule changes.
trait ListingContentRules
{
    // Phone numbers are stored in international form, e.g. +201001234567 (same as Settings).
    private const WHATSAPP_REGEX = '/^\+[1-9]\d{6,14}$/';

    private const ACCESSORY_LIMIT = 30;

    /**
     * WHY: A model or accessory can be deactivated after a listing used it. The listing being edited may keep
     * what it already has; only new choices must be active.
     *
     * @return array<string, mixed>
     */
    protected function contentRules(?EquipmentListing $current = null): array
    {
        $ownModelId = $current?->model_id;
        $ownAccessoryIds = $current?->accessories()->pluck('accessories.id')->all() ?? [];

        return [
            'direction' => ['required', Rule::enum(ListingDirection::class)],
            'deal_type' => ['required', Rule::enum(DealType::class)],
            // WHY: Only active lookup rows can be chosen, so a listing never points at a hidden category.
            'category_id' => ['required', 'integer', Rule::exists('equipment_categories', 'id')->where('is_active', true)],
            // WHY: A model only makes sense under its brand, so brand_id is required whenever model_id is sent.
            'brand_id' => [
                'nullable',
                'required_with:model_id',
                'integer',
                Rule::exists('equipment_brands', 'id')->where('is_active', true),
            ],
            // WHY: The model must belong to the chosen brand, so the form cannot pair Leica with a Trimble model.
            'model_id' => [
                'nullable',
                'integer',
                Rule::exists('equipment_models', 'id')
                    ->where(fn (Builder $query) => $query->where('is_active', true)->orWhere('id', $ownModelId))
                    ->where('brand_id', $this->input('brand_id')),
            ],
            // Free text when the model is not in the list ("other").
            'model_other' => ['nullable', 'string', 'max:255'],
            'serial_number' => ['nullable', 'string', 'max:100'],
            'has_calibration_certificate' => ['sometimes', 'boolean'],
            'has_warranty' => ['sometimes', 'boolean'],
            'accessories' => ['nullable', 'array', 'max:'.self::ACCESSORY_LIMIT],
            'accessories.*.id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('accessories', 'id')
                    ->where(fn (Builder $query) => $query->where('is_active', true)->orWhereIn('id', $ownAccessoryIds)),
            ],
            'accessories.*.quantity' => ['required', 'integer', 'min:1', 'max:99'],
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
            'brand_id.required_with' => 'يرجى اختيار الماركة قبل اختيار الموديل.',
            'model_id.exists' => 'الموديل غير موجود أو لا يتبع الماركة المختارة.',
            'model_other.max' => 'اسم الموديل طويل جداً.',
            'serial_number.max' => 'الرقم التسلسلي طويل جداً.',
            'accessories.array' => 'قائمة الملحقات غير صالحة.',
            'accessories.max' => 'عدد الملحقات كبير جداً.',
            'accessories.*.id.required' => 'يرجى اختيار الملحق.',
            'accessories.*.id.exists' => 'أحد الملحقات غير موجود أو غير مفعّل.',
            'accessories.*.id.distinct' => 'لا يمكن إضافة نفس الملحق مرتين.',
            'accessories.*.quantity.required' => 'يرجى تحديد كمية الملحق.',
            'accessories.*.quantity.min' => 'كمية الملحق يجب ألا تقل عن 1.',
            'accessories.*.quantity.max' => 'كمية الملحق كبيرة جداً.',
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
