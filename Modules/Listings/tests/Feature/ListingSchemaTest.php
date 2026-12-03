<?php

declare(strict_types=1);

namespace Modules\Listings\Tests\Feature;

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Modules\Accounts\Data\Enums\AccountType;
use Modules\Accounts\Data\Models\Account;
use Modules\Accounts\DataAccess\Contracts\AccountRepositoryInterface;
use Modules\Admins\DataAccess\Contracts\AdminRepositoryInterface;
use Modules\Catalog\Data\Models\EquipmentCategory;
use Modules\Catalog\Data\Models\Governorate;
use Modules\Catalog\DataAccess\Contracts\CategoryRepositoryInterface;
use Modules\Catalog\DataAccess\Contracts\GovernorateRepositoryInterface;
use Modules\Listings\Data\Enums\DealType;
use Modules\Listings\Data\Enums\ListingDirection;
use Modules\Listings\Data\Enums\ListingStatus;
use Modules\Listings\Data\Models\EquipmentListing;
use Modules\Listings\DataAccess\Contracts\ListingRepositoryInterface;
use Tests\TestCase;

final class ListingSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_listing_table_matches_the_erd(): void
    {
        $this->assertTrue(Schema::hasColumns('equipment_listings', [
            'id', 'public_id', 'slug', 'account_id', 'direction', 'deal_type',
            'category_id', 'brand_id', 'model_id', 'model_other', 'serial_number',
            'has_calibration_certificate', 'has_warranty', 'title', 'description',
            'seo_description', 'condition', 'manufacture_year', 'governorate_id',
            'whatsapp_number', 'status', 'moderated_by_admin_id', 'moderation_note',
            'published_at', 'content_updated_at', 'created_at', 'updated_at', 'deleted_at',
        ]));
        $this->assertFalse(Schema::hasColumn('equipment_listings', 'price'));
        // V10: the free-text model_name moved to model_other.
        $this->assertFalse(Schema::hasColumn('equipment_listings', 'model_name'));
    }

    public function test_creating_a_listing_fills_a_public_id_and_soft_delete_hides_it(): void
    {
        $listings = $this->app->make(ListingRepositoryInterface::class);
        $listing = $listings->create($this->listingAttributes());

        $this->assertSame(26, strlen($listing->public_id));
        $this->assertNotSame((string) $listing->id, $listing->public_id);

        $listings->delete($listing);

        $this->assertSoftDeleted('equipment_listings', ['id' => $listing->id]);
        $this->assertNull($listings->findByPublicId($listing->public_id));
    }

    public function test_deleting_the_moderating_admin_keeps_the_listing(): void
    {
        $admins = $this->app->make(AdminRepositoryInterface::class);
        $listings = $this->app->make(ListingRepositoryInterface::class);

        $admin = $admins->create([
            'name' => 'Moderator',
            'email' => 'moderator@massah.test',
            'password' => 'secret-secret',
            'is_active' => true,
        ]);

        $listing = $listings->create([
            ...$this->listingAttributes(),
            'moderated_by_admin_id' => $admin->id,
            'moderation_note' => 'Checked',
        ]);

        $admins->delete($admin);

        $fresh = $listings->findByPublicId($listing->public_id);

        $this->assertInstanceOf(EquipmentListing::class, $fresh);
        $this->assertNull($fresh->moderated_by_admin_id);
    }

    public function test_a_category_used_by_a_listing_cannot_be_deleted(): void
    {
        $categories = $this->app->make(CategoryRepositoryInterface::class);
        $listings = $this->app->make(ListingRepositoryInterface::class);

        $listing = $listings->create($this->listingAttributes());
        $category = $listing->category;

        $this->expectException(QueryException::class);

        $categories->delete($category);
    }

    /**
     * @return array<string, mixed>
     */
    private function listingAttributes(): array
    {
        return [
            'slug' => 'total-station-leica',
            'account_id' => $this->account()->id,
            'direction' => ListingDirection::Offer,
            'deal_type' => DealType::Sale,
            'category_id' => $this->category()->id,
            'title' => 'Leica Total Station',
            'governorate_id' => $this->governorate()->id,
            'whatsapp_number' => '01000000000',
            'status' => ListingStatus::Active,
        ];
    }

    private function account(): Account
    {
        return $this->app->make(AccountRepositoryInterface::class)->create([
            'account_type' => AccountType::Individual,
            'email' => 'seller@massah.test',
            'password' => 'secret-secret',
            'is_active' => true,
        ]);
    }

    private function category(): EquipmentCategory
    {
        return $this->app->make(CategoryRepositoryInterface::class)->create([
            'name_ar' => 'توتال ستيشن',
            'name_en' => 'Total Stations',
            'slug' => 'total-stations',
            'is_active' => true,
            'sort_order' => 1,
            'icon' => 'compass',
        ]);
    }

    private function governorate(): Governorate
    {
        return $this->app->make(GovernorateRepositoryInterface::class)->create([
            'name_ar' => 'القاهرة',
            'name_en' => 'Cairo',
            'slug' => 'cairo',
            'is_active' => true,
        ]);
    }
}
