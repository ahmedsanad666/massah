<?php

declare(strict_types=1);

namespace Modules\Listings\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Accounts\Data\Enums\AccountType;
use Modules\Accounts\Data\Models\Account;
use Modules\Accounts\Data\Models\OrganizationProfile;
use Modules\Accounts\Data\Models\OrganizationType;
use Modules\Catalog\Data\Enums\CategoryIcon;
use Modules\Catalog\Data\Models\Accessory;
use Modules\Catalog\Data\Models\EquipmentBrand;
use Modules\Catalog\Data\Models\EquipmentCategory;
use Modules\Catalog\Data\Models\Governorate;
use Modules\Listings\Data\Enums\DealType;
use Modules\Listings\Data\Enums\ListingDirection;
use Modules\Listings\Data\Enums\ListingStatus;
use Modules\Listings\Data\Models\EquipmentListing;
use Modules\Listings\DataAccess\Contracts\ListingRepositoryInterface;
use Modules\Settings\Business\Services\SettingsQueryService;
use Modules\Settings\Data\database\seeders\SiteSettingSeeder;
use Tests\TestCase;

final class HomePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_exposes_public_data_and_the_blade_title(): void
    {
        $this->seed(SiteSettingSeeder::class);
        Cache::forget(SettingsQueryService::CACHE_KEY);
        Cache::forget(SettingsQueryService::BRAND_CACHE_KEY);
        Cache::forget(SettingsQueryService::SEO_CACHE_KEY);

        $category = EquipmentCategory::query()->create([
            'name_ar' => 'محطات رصد',
            'name_en' => 'Total Stations',
            'slug' => 'total-stations',
            'is_active' => true,
            'sort_order' => 1,
            'icon' => CategoryIcon::TotalStation,
        ]);

        foreach (['robotic' => true, 'retired' => false] as $slug => $isActive) {
            EquipmentCategory::query()->create([
                'parent_id' => $category->id,
                'name_ar' => $slug,
                'name_en' => $slug,
                'slug' => $slug,
                'is_active' => $isActive,
                'sort_order' => 1,
                'icon' => CategoryIcon::TotalStation,
            ]);
        }

        $governorate = Governorate::query()->create([
            'name_ar' => 'القاهرة',
            'name_en' => 'Cairo',
            'slug' => 'cairo',
            'is_active' => true,
        ]);

        $brand = EquipmentBrand::query()->create([
            'name' => 'Leica',
            'slug' => 'leica',
            'is_active' => true,
        ]);

        $seller = Account::query()->create([
            'account_type' => AccountType::Individual,
            'email' => 'seller@massah.test',
            'password' => 'secret-secret',
            'is_active' => true,
        ]);

        $listing = $this->app->make(ListingRepositoryInterface::class)->create([
            'slug' => 'leica-ts16',
            'account_id' => $seller->id,
            'direction' => ListingDirection::Offer,
            'deal_type' => DealType::Sale,
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'model_other' => 'TS16',
            'has_warranty' => true,
            'title' => 'Leica TS16',
            'serial_number' => 'SN-SECRET-99',
            'governorate_id' => $governorate->id,
            'whatsapp_number' => '+201001234567',
            'status' => ListingStatus::Active,
            'published_at' => now(),
            'content_updated_at' => now(),
        ]);

        $tripod = Accessory::query()->create([
            'name_ar' => 'حامل ثلاثي',
            'name_en' => 'Tripod',
            'slug' => 'tripod',
            'is_active' => true,
        ]);
        $this->app->make(ListingRepositoryInterface::class)->syncAccessories($listing, [$tripod->id => 2]);

        Storage::fake('public');

        foreach (range(1, 5) as $number) {
            $listing->addMedia(UploadedFile::fake()->image("photo-{$number}.jpg"))
                ->toMediaCollection(EquipmentListing::PHOTOS);
        }

        $this->app->make(ListingRepositoryInterface::class)->create([
            'slug' => 'hidden-unit',
            'account_id' => $seller->id,
            'direction' => ListingDirection::Offer,
            'deal_type' => DealType::Sale,
            'category_id' => $category->id,
            'title' => 'Hidden unit',
            'governorate_id' => $governorate->id,
            'whatsapp_number' => '+201001234567',
            'status' => ListingStatus::Hidden,
            'published_at' => now(),
            'content_updated_at' => now(),
        ]);

        $type = OrganizationType::query()->create([
            'name_ar' => 'توكيل',
            'name_en' => 'Dealer',
            'slug' => 'dealer',
            'is_active' => true,
        ]);

        $office = Account::query()->create([
            'account_type' => AccountType::Organization,
            'email' => 'office@massah.test',
            'password' => 'secret-secret',
            'is_active' => true,
            'verified_at' => now(),
        ]);

        OrganizationProfile::query()->create([
            'account_id' => $office->id,
            'organization_type_id' => $type->id,
            'name' => 'الدلتا للأجهزة',
            'slug' => 'delta',
            'about' => 'وكيل أجهزة مساحة',
            'governorate_id' => $governorate->id,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('<title>مساحة — سوق معدات المساحة في مصر</title>', false)
            ->assertSee('application/ld+json', false)
            ->assertDontSee('SN-SECRET-99')
            ->assertDontSee('Hidden unit')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/Home')
                ->where('stats.listings_count', 1)
                ->where('stats.governorates_count', 1)
                ->where('stats.organizations_count', 1)
                ->has('latestListings', 1)
                ->where('latestListings.0.public_id', $listing->public_id)
                ->where('latestListings.0.title', 'Leica TS16')
                ->where('latestListings.0.model_name', 'TS16')
                ->where('latestListings.0.has_warranty', true)
                ->where('latestListings.0.accessories', ['حامل ثلاثي'])
                ->has('latestListings.0.photos', 4)
                ->missing('latestListings.0.id')
                ->missing('latestListings.0.serial_number')
                ->where('categories.0.slug', 'total-stations')
                ->missing('categories.0.listings_count')
                ->missing('categories.0.id')
                ->where('categories.0.children', [['name_ar' => 'robotic', 'slug' => 'robotic']])
                ->missing('brands')
                ->where('governorates.0.slug', 'cairo')
                ->missing('governorates.0.id')
                ->where('verifiedOrganizations.0.slug', 'delta')
                ->where('verifiedOrganizations.0.name', 'الدلتا للأجهزة')
                ->missing('verifiedOrganizations.0.id'));

        // A soft-deleted seller takes their listings off the homepage instead of breaking it.
        $seller->delete();

        $this->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('latestListings', 0)
                ->where('stats.listings_count', 0));
    }

    public function test_other_pages_do_not_use_the_homepage_as_their_canonical_url(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('<link rel="canonical" href="'.route('login').'">', false);
    }
}
