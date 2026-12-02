<?php

declare(strict_types=1);

namespace Modules\Core\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Modules\Accounts\Data\Enums\AccountType;
use Modules\Accounts\Data\Models\IndividualProfile;
use Modules\Accounts\Data\Models\OrganizationProfile;
use Modules\Accounts\DataAccess\Contracts\AccountRepositoryInterface;
use Modules\Catalog\DataAccess\Contracts\CategoryRepositoryInterface;
use Modules\Catalog\DataAccess\Contracts\GovernorateRepositoryInterface;
use Modules\Listings\Data\Enums\DealType;
use Modules\Listings\Data\Enums\ListingDirection;
use Modules\Listings\Data\Enums\ListingStatus;
use Modules\Listings\Data\Models\EquipmentListing;
use Modules\Listings\DataAccess\Contracts\ListingRepositoryInterface;
use Tests\TestCase;

final class MediaLibraryTest extends TestCase
{
    use RefreshDatabase;

    private const TINY_PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

    public function test_media_table_matches_the_package_schema(): void
    {
        $this->assertTrue(Schema::hasColumns('media', [
            'id', 'model_type', 'model_id', 'uuid', 'collection_name', 'name', 'file_name',
            'mime_type', 'disk', 'conversions_disk', 'size', 'manipulations', 'custom_properties',
            'generated_conversions', 'responsive_images', 'order_column', 'created_at', 'updated_at',
        ]));
    }

    public function test_collections_keep_the_agreed_file_limits(): void
    {
        $photos = (new EquipmentListing)->getMediaCollection('photos');
        $avatar = (new IndividualProfile)->getMediaCollection('avatar');
        $logo = (new OrganizationProfile)->getMediaCollection('logo');
        $cover = (new OrganizationProfile)->getMediaCollection('cover');

        $this->assertNotNull($photos);
        $this->assertSame(10, $photos->collectionSizeLimit);
        $this->assertNotNull($avatar);
        $this->assertTrue($avatar->singleFile);
        $this->assertNotNull($logo);
        $this->assertTrue($logo->singleFile);
        $this->assertNotNull($cover);
        $this->assertTrue($cover->singleFile);
    }

    public function test_a_listing_and_profile_store_an_image_in_their_collection(): void
    {
        Storage::fake('public');

        $listing = $this->listing();
        $profile = $this->profile();
        $png = base64_decode(self::TINY_PNG, true);
        $this->assertNotFalse($png);

        $listing->addMediaFromString($png)
            ->usingFileName('pixel.png')
            ->toMediaCollection('photos');

        $profile->addMediaFromString($png)
            ->usingFileName('avatar.png')
            ->toMediaCollection('avatar');

        $this->assertSame('photos', $listing->getFirstMedia('photos')?->collection_name);
        $this->assertSame('avatar', $profile->getFirstMedia('avatar')?->collection_name);
    }

    private function listing(): EquipmentListing
    {
        $account = $this->app->make(AccountRepositoryInterface::class)->create([
            'account_type' => AccountType::Individual,
            'email' => 'seller@massah.test',
            'password' => 'secret-secret',
            'is_active' => true,
        ]);

        $category = $this->app->make(CategoryRepositoryInterface::class)->create([
            'name_ar' => 'توتال ستيشن',
            'name_en' => 'Total Stations',
            'slug' => 'total-stations',
            'is_active' => true,
            'sort_order' => 1,
            'icon' => 'compass',
        ]);

        $governorate = $this->app->make(GovernorateRepositoryInterface::class)->create([
            'name_ar' => 'القاهرة',
            'name_en' => 'Cairo',
            'slug' => 'cairo',
            'is_active' => true,
        ]);

        return $this->app->make(ListingRepositoryInterface::class)->create([
            'slug' => 'total-station-leica',
            'account_id' => $account->id,
            'direction' => ListingDirection::Offer,
            'deal_type' => DealType::Sale,
            'category_id' => $category->id,
            'title' => 'Leica Total Station',
            'governorate_id' => $governorate->id,
            'whatsapp_number' => '01000000000',
            'status' => ListingStatus::Active,
        ]);
    }

    private function profile(): IndividualProfile
    {
        $account = $this->app->make(AccountRepositoryInterface::class)->create([
            'account_type' => AccountType::Individual,
            'email' => 'engineer@massah.test',
            'password' => 'secret-secret',
            'is_active' => true,
        ]);

        return IndividualProfile::query()->create([
            'account_id' => $account->id,
            'full_name' => 'مهندس مساحة',
        ]);
    }
}
