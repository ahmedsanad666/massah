<?php

declare(strict_types=1);

namespace Modules\Accounts\Data\database\seeders;

use Illuminate\Database\Seeder;
use Modules\Accounts\Data\Enums\AccountType;
use Modules\Accounts\Data\Models\Account;
use Modules\Accounts\Data\Models\IndividualProfile;
use Modules\Accounts\Data\Models\OrganizationProfile;
use Modules\Accounts\Data\Models\OrganizationType;
use Modules\Catalog\Data\Models\Governorate;

// MODULE: Accounts | LAYER: Data (seeders)
// WHY: Accounts owns the accounts tables, so only this module's seeder writes them.
// The Listings seeder just looks the owners up by email.
class DemoAccountSeeder extends Seeder
{
    // WHY: A shared, obviously fake password. These accounts exist only in local databases.
    public const PASSWORD = 'password';

    public function run(): void
    {
        // WHY: No environment check here. DatabaseSeeder decides when demo data runs (local only),
        // so tests can call this seeder directly.
        foreach (self::definitions() as $definition) {
            if (Account::query()->where('email', $definition['email'])->exists()) {
                continue;
            }

            $governorateId = Governorate::query()->where('slug', $definition['governorate'])->value('id');

            $account = Account::query()->create([
                'account_type' => $definition['type'],
                'email' => $definition['email'],
                'password' => self::PASSWORD,
                'is_active' => true,
                'email_verified_at' => now(),
                'verified_at' => $definition['verified'] ? now() : null,
            ]);

            if ($definition['type'] === AccountType::Individual) {
                IndividualProfile::query()->create([
                    'account_id' => $account->id,
                    'full_name' => $definition['name'],
                    'professional_title' => $definition['title'],
                    'about' => $definition['about'],
                    'governorate_id' => $governorateId,
                    'whatsapp_number' => $definition['whatsapp'],
                ]);

                continue;
            }

            OrganizationProfile::query()->create([
                'account_id' => $account->id,
                'organization_type_id' => OrganizationType::query()->where('slug', $definition['org_type'])->value('id'),
                'name' => $definition['name'],
                'slug' => $definition['slug'],
                'about' => $definition['about'],
                'governorate_id' => $governorateId,
                'address_text' => $definition['address'],
                'website_url' => null,
                'whatsapp_number' => $definition['whatsapp'],
            ]);
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function definitions(): array
    {
        return [
            [
                'email' => 'ahmed.mostafa@demo.massah.test',
                'type' => AccountType::Individual,
                'name' => 'أحمد مصطفى',
                'title' => 'مهندس مساحة',
                'about' => 'مهندس مساحة بخبرة 12 سنة في أعمال الرفع المساحي والتوقيع للمشروعات الإنشائية.',
                'governorate' => 'cairo',
                'whatsapp' => '+201001234501',
                'verified' => true,
            ],
            [
                'email' => 'karim.fouad@demo.massah.test',
                'type' => AccountType::Individual,
                'name' => 'كريم فؤاد',
                'title' => 'مساح ميداني',
                'about' => 'أعمل في المساحة الميدانية وأبيع وأشتري الأجهزة المستعملة بعد الفحص والمعايرة.',
                'governorate' => 'alexandria',
                'whatsapp' => '+201001234502',
                'verified' => false,
            ],
            [
                'email' => 'nile-survey@demo.massah.test',
                'type' => AccountType::Organization,
                'name' => 'النيل للأعمال المساحية',
                'slug' => 'nile-survey-works',
                'org_type' => 'engineering-office',
                'about' => 'مكتب هندسي متخصص في الأعمال المساحية والخرائط الطبوغرافية.',
                'address' => 'مدينة نصر، القاهرة',
                'governorate' => 'cairo',
                'whatsapp' => '+201001234503',
                'verified' => true,
            ],
            [
                'email' => 'delta-contracting@demo.massah.test',
                'type' => AccountType::Organization,
                'name' => 'دلتا للمقاولات',
                'slug' => 'delta-contracting',
                'org_type' => 'contractor',
                'about' => 'شركة مقاولات تجدد أجهزتها المساحية وتبيع الفائض بحالة ممتازة.',
                'address' => 'المنصورة، الدقهلية',
                'governorate' => 'dakahlia',
                'whatsapp' => '+201001234504',
                'verified' => false,
            ],
            [
                'email' => 'geo-tech-egypt@demo.massah.test',
                'type' => AccountType::Organization,
                'name' => 'جيو تك مصر',
                'slug' => 'geo-tech-egypt',
                'org_type' => 'equipment-trader',
                'about' => 'تاجر أجهزة مساحة جديدة ومستعملة، بيع وإيجار وصيانة.',
                'address' => 'الدقي، الجيزة',
                'governorate' => 'giza',
                'whatsapp' => '+201001234505',
                'verified' => true,
            ],
        ];
    }
}
