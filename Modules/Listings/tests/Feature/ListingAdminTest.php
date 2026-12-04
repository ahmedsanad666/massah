<?php

declare(strict_types=1);

namespace Modules\Listings\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Accounts\Data\Enums\AccountType;
use Modules\Accounts\Data\Models\Account;
use Modules\Accounts\DataAccess\Contracts\AccountRepositoryInterface;
use Modules\Accounts\DataAccess\Contracts\IndividualProfileRepositoryInterface;
use Modules\Admins\Data\database\seeders\PermissionSeeder;
use Modules\Admins\Data\database\seeders\RoleSeeder;
use Modules\Admins\Data\Models\Admin;
use Modules\Admins\DataAccess\Contracts\AdminRepositoryInterface;
use Modules\Catalog\Data\Models\EquipmentBrand;
use Modules\Catalog\Data\Models\EquipmentCategory;
use Modules\Catalog\Data\Models\Governorate;
use Modules\Core\Enums\Permission;
use Modules\Listings\Business\DTOs\ListingFiltersData;
use Modules\Listings\Business\Events\ListingPublished;
use Modules\Listings\Business\Services\ListingQueryService;
use Modules\Listings\Data\Enums\DealType;
use Modules\Listings\Data\Enums\ListingDirection;
use Modules\Listings\Data\Enums\ListingStatus;
use Modules\Listings\Data\Models\EquipmentListing;
use Modules\Listings\DataAccess\Contracts\ListingRepositoryInterface;
use Modules\Listings\Presentation\Http\Resources\ListingResource;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class ListingAdminTest extends TestCase
{
    use RefreshDatabase;

    private int $sequence = 0;

    // ---------------------------------------------------------------- access

    public function test_guest_is_redirected_to_admin_login(): void
    {
        $this->get(route('admin.listings.index'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_admin_without_permissions_is_forbidden_everywhere(): void
    {
        $this->seed(PermissionSeeder::class);

        $admin = $this->admin('editor@massah.test');
        $listing = $this->listing();

        $this->actingAs($admin, 'admin')->get(route('admin.listings.index'))->assertForbidden();
        $this->actingAs($admin, 'admin')->get(route('admin.listings.create'))->assertForbidden();
        $this->actingAs($admin, 'admin')->post(route('admin.listings.store'), $this->payload())->assertForbidden();
        $this->actingAs($admin, 'admin')->get(route('admin.listings.edit', $listing))->assertForbidden();
        $this->actingAs($admin, 'admin')->put(route('admin.listings.update', $listing), $this->updatePayload())->assertForbidden();
        $this->actingAs($admin, 'admin')
            ->patch(route('admin.listings.status', $listing), ['status' => 'hidden', 'moderation_note' => 'x'])
            ->assertForbidden();
        $this->actingAs($admin, 'admin')->delete(route('admin.listings.destroy', $listing))->assertForbidden();
        $this->actingAs($admin, 'admin')->post(route('admin.listings.restore', $listing))->assertForbidden();
        $this->actingAs($admin, 'admin')->getJson(route('admin.listings.accounts.search', ['q' => 'seller']))->assertForbidden();

        $this->assertNotSoftDeleted($listing);
        $this->assertSame(ListingStatus::Active, $listing->refresh()->status);
    }

    public function test_each_permission_unlocks_only_its_own_action(): void
    {
        $this->seed(PermissionSeeder::class);

        $viewer = $this->admin('viewer@massah.test');
        $viewer->givePermissionTo(Permission::ListingsView->value);

        $moderator = $this->admin('moderator@massah.test');
        $moderator->givePermissionTo(Permission::ListingsModerate->value);

        $listing = $this->listing();

        $this->actingAs($viewer, 'admin')->get(route('admin.listings.index'))->assertOk();
        $this->actingAs($viewer, 'admin')
            ->patch(route('admin.listings.status', $listing), ['status' => 'closed'])
            ->assertForbidden();

        $this->actingAs($moderator, 'admin')
            ->patch(route('admin.listings.status', $listing), ['status' => 'closed'])
            ->assertRedirect();

        $this->assertSame(ListingStatus::Closed, $listing->refresh()->status);
    }

    // ---------------------------------------------------------------- create

    public function test_create_stores_the_listing_with_a_slug_ulid_and_timestamps(): void
    {
        Event::fake([ListingPublished::class]);

        $admin = $this->superAdmin();
        $account = $this->account('seller@massah.test');

        $response = $this->actingAs($admin, 'admin')
            ->post(route('admin.listings.store'), $this->payload(['account_public_id' => $account->public_id]));

        $listing = EquipmentListing::query()->firstOrFail();

        // After creating, the admin goes back to the list.
        $response->assertRedirect(route('admin.listings.index'))
            ->assertSessionHas('success', 'تم إنشاء الإعلان بنجاح.');

        $this->assertSame('leica-ts16-total-station', $listing->slug);
        $this->assertSame(26, strlen($listing->public_id));
        $this->assertSame($account->id, $listing->account_id);
        $this->assertSame(ListingStatus::Active, $listing->status);
        $this->assertNotNull($listing->published_at);
        $this->assertNotNull($listing->content_updated_at);
        $this->assertSame('+201001234567', $listing->whatsapp_number);

        Event::assertDispatched(ListingPublished::class);
    }

    public function test_a_second_listing_with_the_same_title_gets_a_numeric_slug_suffix(): void
    {
        $admin = $this->superAdmin();
        $account = $this->account('seller@massah.test');
        $payload = $this->payload(['account_public_id' => $account->public_id]);

        $this->actingAs($admin, 'admin')->post(route('admin.listings.store'), $payload)->assertRedirect();
        $this->actingAs($admin, 'admin')->post(route('admin.listings.store'), $payload)->assertRedirect();

        $this->assertEqualsCanonicalizing(
            ['leica-ts16-total-station', 'leica-ts16-total-station-2'],
            EquipmentListing::query()->pluck('slug')->all(),
        );
    }

    public function test_a_title_that_slugs_to_nothing_gets_a_fallback_slug(): void
    {
        $admin = $this->superAdmin();
        $account = $this->account('seller@massah.test');

        $this->actingAs($admin, 'admin')
            ->post(route('admin.listings.store'), $this->payload([
                'account_public_id' => $account->public_id,
                'title' => '!!!',
            ]))
            ->assertRedirect();

        $this->assertStringStartsWith('listing-', EquipmentListing::query()->firstOrFail()->slug);
    }

    public function test_a_slug_is_unique_even_against_a_soft_deleted_listing(): void
    {
        $admin = $this->superAdmin();
        $account = $this->account('seller@massah.test');
        $payload = $this->payload(['account_public_id' => $account->public_id]);

        $this->actingAs($admin, 'admin')->post(route('admin.listings.store'), $payload)->assertRedirect();
        EquipmentListing::query()->firstOrFail()->delete();

        $this->actingAs($admin, 'admin')->post(route('admin.listings.store'), $payload)->assertRedirect();

        $this->assertSame(2, EquipmentListing::withTrashed()->count());
    }

    public function test_a_hidden_listing_is_not_published_and_fires_no_event(): void
    {
        Event::fake([ListingPublished::class]);

        $admin = $this->superAdmin();
        $account = $this->account('seller@massah.test');

        $this->actingAs($admin, 'admin')
            ->post(route('admin.listings.store'), $this->payload([
                'account_public_id' => $account->public_id,
                'status' => 'hidden',
            ]))
            ->assertRedirect();

        $listing = EquipmentListing::query()->firstOrFail();

        $this->assertSame(ListingStatus::Hidden, $listing->status);
        $this->assertNull($listing->published_at);
        $this->assertNotNull($listing->content_updated_at);

        Event::assertNotDispatched(ListingPublished::class);
    }

    // ------------------------------------------------------------ validation

    /**
     * @return array<string, array{0: array<string, mixed>, 1: string}>
     */
    public static function invalidPayloads(): array
    {
        return [
            'missing title' => [['title' => ''], 'title'],
            'bad whatsapp (local format)' => [['whatsapp_number' => '01001234567'], 'whatsapp_number'],
            'year too old' => [['manufacture_year' => 1900], 'manufacture_year'],
            'year too far ahead' => [['manufacture_year' => 3000], 'manufacture_year'],
            'unknown direction' => [['direction' => 'sideways'], 'direction'],
            'unknown status' => [['status' => 'draft'], 'status'],
            'unknown condition' => [['condition' => 'broken'], 'condition'],
            'long seo description' => [['seo_description' => str_repeat('a', 301)], 'seo_description'],
            'unknown category' => [['category_id' => 999999], 'category_id'],
            'unknown account' => [['account_public_id' => '01ARZ3NDEKTSV4RRFFQ69G5FAV'], 'account_public_id'],
        ];
    }

    /**
     * @param  array<string, mixed>  $override
     */
    #[DataProvider('invalidPayloads')]
    public function test_invalid_input_is_rejected(array $override, string $errorKey): void
    {
        $admin = $this->superAdmin();
        $account = $this->account('seller@massah.test');

        $this->actingAs($admin, 'admin')
            ->from(route('admin.listings.create'))
            ->post(route('admin.listings.store'), $this->payload([
                'account_public_id' => $account->public_id,
                ...$override,
            ]))
            ->assertRedirect(route('admin.listings.create'))
            ->assertSessionHasErrors($errorKey);

        $this->assertSame(0, EquipmentListing::query()->count());
    }

    public function test_inactive_lookups_and_accounts_are_rejected(): void
    {
        $admin = $this->superAdmin();
        $inactiveCategory = $this->category('old-category', active: false);
        $inactiveBrand = $this->brand('Old Brand', active: false);
        $inactiveGovernorate = $this->governorate('old-gov', active: false);
        $inactiveAccount = $this->account('inactive@massah.test', active: false);

        $this->actingAs($admin, 'admin')
            ->from(route('admin.listings.create'))
            ->post(route('admin.listings.store'), $this->payload([
                'account_public_id' => $inactiveAccount->public_id,
                'category_id' => $inactiveCategory->id,
                'brand_id' => $inactiveBrand->id,
                'governorate_id' => $inactiveGovernorate->id,
            ]))
            ->assertSessionHasErrors(['account_public_id', 'category_id', 'brand_id', 'governorate_id']);

        $this->assertSame(0, EquipmentListing::query()->count());
    }

    public function test_a_soft_deleted_account_cannot_own_a_new_listing(): void
    {
        $admin = $this->superAdmin();
        $account = $this->account('gone@massah.test');
        $account->delete();

        $this->actingAs($admin, 'admin')
            ->from(route('admin.listings.create'))
            ->post(route('admin.listings.store'), $this->payload(['account_public_id' => $account->public_id]))
            ->assertSessionHasErrors('account_public_id');
    }

    // ---------------------------------------------------------------- update

    public function test_update_changes_content_but_keeps_slug_owner_and_status(): void
    {
        $admin = $this->superAdmin();
        $listing = $this->listing(['content_updated_at' => now()->subYear()]);
        $slug = $listing->slug;
        $ownerId = $listing->account_id;
        $before = $listing->content_updated_at;

        $this->actingAs($admin, 'admin')
            ->from(route('admin.listings.edit', $listing))
            ->put(route('admin.listings.update', $listing), $this->updatePayload([
                'title' => 'Trimble S7 Robotic Station',
                // A tampered request tries to move the owner and change the status.
                'account_public_id' => $this->account('thief@massah.test')->public_id,
                'status' => 'hidden',
            ]))
            // After saving an edit, the admin goes back to the list.
            ->assertRedirect(route('admin.listings.index'))
            ->assertSessionHas('success', 'تم تحديث الإعلان بنجاح.');

        $listing->refresh();

        $this->assertSame('Trimble S7 Robotic Station', $listing->title);
        $this->assertSame($slug, $listing->slug);
        $this->assertSame($ownerId, $listing->account_id);
        $this->assertSame(ListingStatus::Active, $listing->status);
        $this->assertTrue($listing->content_updated_at->greaterThan($before));
    }

    public function test_update_can_clear_optional_fields(): void
    {
        $admin = $this->superAdmin();
        $listing = $this->listing(['model_other' => 'TS16', 'manufacture_year' => 2020]);

        $this->actingAs($admin, 'admin')
            ->from(route('admin.listings.edit', $listing))
            ->put(route('admin.listings.update', $listing), $this->updatePayload([
                'model_other' => '',
                'manufacture_year' => '',
                'brand_id' => '',
                'condition' => '',
            ]))
            ->assertSessionHasNoErrors();

        $listing->refresh();

        $this->assertNull($listing->model_other);
        $this->assertNull($listing->manufacture_year);
        $this->assertNull($listing->brand_id);
        $this->assertNull($listing->condition);
    }

    // ------------------------------------------------------------ moderation

    public function test_hiding_requires_a_note(): void
    {
        $admin = $this->superAdmin();
        $listing = $this->listing();

        $this->actingAs($admin, 'admin')
            ->from(route('admin.listings.index'))
            ->patch(route('admin.listings.status', $listing), ['status' => 'hidden'])
            ->assertRedirect()
            ->assertSessionHasErrors('moderation_note');

        $this->assertSame(ListingStatus::Active, $listing->refresh()->status);
    }

    public function test_hiding_stores_the_note_and_the_acting_admin(): void
    {
        $admin = $this->superAdmin();
        $listing = $this->listing();

        $this->actingAs($admin, 'admin')
            ->from(route('admin.listings.index'))
            ->patch(route('admin.listings.status', $listing), [
                'status' => 'hidden',
                'moderation_note' => 'صور غير واضحة',
                // A tampered request tries to blame another admin.
                'moderated_by_admin_id' => 999,
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'تم تحديث حالة الإعلان.');

        $listing->refresh();

        $this->assertSame(ListingStatus::Hidden, $listing->status);
        $this->assertSame('صور غير واضحة', $listing->moderation_note);
        $this->assertSame($admin->id, $listing->moderated_by_admin_id);
    }

    public function test_reactivating_clears_the_note_and_keeps_the_first_published_date(): void
    {
        $admin = $this->superAdmin();
        $first = now()->subDays(10)->startOfSecond();
        $listing = $this->listing(['published_at' => $first]);

        $this->actingAs($admin, 'admin')
            ->patch(route('admin.listings.status', $listing), ['status' => 'hidden', 'moderation_note' => 'تحقق'])
            ->assertRedirect();

        $this->actingAs($admin, 'admin')
            ->patch(route('admin.listings.status', $listing), ['status' => 'active'])
            ->assertRedirect();

        $listing->refresh();

        $this->assertSame(ListingStatus::Active, $listing->status);
        $this->assertNull($listing->moderation_note);
        $this->assertTrue($listing->published_at->equalTo($first));
    }

    public function test_the_first_activation_sets_published_at_and_fires_the_event_once(): void
    {
        Event::fake([ListingPublished::class]);

        $admin = $this->superAdmin();
        $listing = $this->listing(['status' => ListingStatus::Hidden, 'published_at' => null]);

        $this->actingAs($admin, 'admin')
            ->patch(route('admin.listings.status', $listing), ['status' => 'active'])
            ->assertRedirect();

        $this->assertNotNull($listing->refresh()->published_at);
        Event::assertDispatchedTimes(ListingPublished::class, 1);

        $this->actingAs($admin, 'admin')
            ->patch(route('admin.listings.status', $listing), ['status' => 'closed'])
            ->assertRedirect();
        $this->actingAs($admin, 'admin')
            ->patch(route('admin.listings.status', $listing), ['status' => 'active'])
            ->assertRedirect();

        Event::assertDispatchedTimes(ListingPublished::class, 1);
    }

    public function test_moderation_does_not_touch_content_updated_at(): void
    {
        $admin = $this->superAdmin();
        $stamp = now()->subMonth()->startOfSecond();
        $listing = $this->listing(['content_updated_at' => $stamp]);

        $this->actingAs($admin, 'admin')
            ->patch(route('admin.listings.status', $listing), ['status' => 'closed'])
            ->assertRedirect();

        $this->assertTrue($listing->refresh()->content_updated_at->equalTo($stamp));
    }

    // -------------------------------------------------------- delete/restore

    public function test_delete_is_soft_and_a_deleted_listing_can_be_restored(): void
    {
        $admin = $this->superAdmin();
        $listing = $this->listing();

        $this->actingAs($admin, 'admin')
            ->from(route('admin.listings.index'))
            ->delete(route('admin.listings.destroy', $listing))
            ->assertRedirect()
            ->assertSessionHas('success', 'تم حذف الإعلان.');

        $this->assertSoftDeleted($listing);

        // Every route except restore treats a deleted listing as missing.
        $this->actingAs($admin, 'admin')->get(route('admin.listings.edit', $listing))->assertNotFound();
        $this->actingAs($admin, 'admin')->delete(route('admin.listings.destroy', $listing))->assertNotFound();

        $this->actingAs($admin, 'admin')
            ->from(route('admin.listings.index'))
            ->post(route('admin.listings.restore', $listing))
            ->assertRedirect()
            ->assertSessionHas('success', 'تمت استعادة الإعلان.');

        $this->assertNotSoftDeleted($listing);
    }

    // ---------------------------------------------------------------- reads

    public function test_index_renders_with_the_listing_shape_and_form_options(): void
    {
        $admin = $this->superAdmin();
        $this->listing();

        $this->actingAs($admin, 'admin')
            ->get(route('admin.listings.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Listings/Index', false)
                ->has('listings.data', 1)
                ->has('listings.meta')
                ->has('listings.links')
                ->where('listings.data.0.status', 'active')
                ->where('listings.data.0.account.email', 'seller@massah.test')
                ->where('listings.data.0.category_name', 'توتال ستيشن')
                ->where('filters', [])
                ->has('options.categories', 1)
                ->has('options.brands')
                ->has('options.governorates', 1)
                ->where('options.statuses', ['active', 'closed', 'hidden'])
                ->where('options.trashed', ['without', 'with', 'only']));
    }

    public function test_no_response_exposes_an_internal_id(): void
    {
        $admin = $this->superAdmin();
        $listing = $this->listing();

        $this->actingAs($admin, 'admin')
            ->get(route('admin.listings.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Listings/Index', false)
                ->missing('listings.data.0.id')
                ->missing('listings.data.0.account_id')
                ->missing('listings.data.0.account.id')
                ->where('listings.data.0.public_id', $listing->public_id));

        $this->actingAs($admin, 'admin')
            ->get(route('admin.listings.edit', $listing))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Listings/Edit', false)
                ->missing('listing.id')
                ->missing('listing.account.id')
                ->where('listing.public_id', $listing->public_id)
                ->where('listing.title', $listing->title));
    }

    public function test_create_page_renders_with_options(): void
    {
        $admin = $this->superAdmin();
        $this->category('total-stations');

        $this->actingAs($admin, 'admin')
            ->get(route('admin.listings.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Listings/Create', false)
                ->has('options.categories', 1)
                ->where('options.directions', ['offer', 'request'])
                ->where('options.deal_types', ['sale', 'rent'])
                ->where('options.conditions', ['new', 'used', 'refurbished']));
    }

    public function test_form_options_only_list_active_reachable_categories_in_tree_order(): void
    {
        $admin = $this->superAdmin();
        $root = $this->category('survey', name: 'أجهزة المساحة');
        $this->category('levels', parentId: $root->id, name: 'مستويات');
        $hiddenRoot = $this->category('hidden-root', active: false, name: 'مخفي');
        $this->category('orphan', parentId: $hiddenRoot->id, name: 'يتيم');

        $this->actingAs($admin, 'admin')
            ->get(route('admin.listings.create'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Listings/Create', false)
                ->has('options.categories', 2)
                ->where('options.categories.0.label', 'أجهزة المساحة')
                ->where('options.categories.0.depth', 0)
                ->where('options.categories.1.label', 'مستويات')
                ->where('options.categories.1.depth', 1));
    }

    public function test_filters_narrow_the_list(): void
    {
        $admin = $this->superAdmin();
        $category = $this->category('drones');
        $brand = $this->brand('DJI');

        $this->listing(['title' => 'Leica TS16']);
        $this->listing(['title' => 'DJI Matrice', 'category_id' => $category->id, 'brand_id' => $brand->id]);
        $this->listing(['title' => 'Level Request', 'direction' => ListingDirection::Request, 'status' => ListingStatus::Hidden]);
        $this->listing(['title' => 'Rental Station', 'deal_type' => DealType::Rent]);

        $count = fn (array $query): int => count($this->actingAs($admin, 'admin')
            ->get(route('admin.listings.index', $query))
            ->assertOk()
            ->viewData('page')['props']['listings']['data']);

        $this->assertSame(4, $count([]));
        $this->assertSame(1, $count(['search' => 'matrice']));
        $this->assertSame(1, $count(['status' => 'hidden']));
        $this->assertSame(1, $count(['direction' => 'request']));
        $this->assertSame(1, $count(['deal_type' => 'rent']));
        $this->assertSame(1, $count(['category_id' => $category->id]));
        $this->assertSame(1, $count(['brand_id' => $brand->id]));
        $this->assertSame(0, $count(['search' => 'matrice', 'status' => 'hidden']));
    }

    public function test_search_matches_a_public_id_and_treats_wildcards_literally(): void
    {
        $admin = $this->superAdmin();
        $target = $this->listing(['title' => 'Leica TS16']);
        $this->listing(['title' => 'Trimble S7']);

        $count = fn (string $term): int => count($this->actingAs($admin, 'admin')
            ->get(route('admin.listings.index', ['search' => $term]))
            ->viewData('page')['props']['listings']['data']);

        $this->assertSame(1, $count($target->public_id));
        // A "%" must not behave like a match-everything wildcard.
        $this->assertSame(0, $count('%'));
        $this->assertSame(0, $count('_'));
    }

    public function test_the_trashed_filter_controls_deleted_listings(): void
    {
        $admin = $this->superAdmin();
        $this->listing(['title' => 'Alive']);
        $this->listing(['title' => 'Gone'])->delete();

        $count = fn (array $query): int => count($this->actingAs($admin, 'admin')
            ->get(route('admin.listings.index', $query))
            ->viewData('page')['props']['listings']['data']);

        $this->assertSame(1, $count([]));
        $this->assertSame(2, $count(['trashed' => 'with']));
        $this->assertSame(1, $count(['trashed' => 'only']));
    }

    public function test_the_list_is_paginated_newest_first_and_keeps_filters_in_links(): void
    {
        $admin = $this->superAdmin();

        foreach (range(1, 17) as $number) {
            $this->listing(['title' => "Station {$number}", 'created_at' => now()->subMinutes(100 - $number)]);
        }

        $this->actingAs($admin, 'admin')
            ->get(route('admin.listings.index', ['direction' => 'offer']))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Listings/Index', false)
                ->has('listings.data', 15)
                ->where('listings.meta.total', 17)
                ->where('listings.meta.last_page', 2)
                ->where('listings.data.0.title', 'Station 17')
                ->where('listings.links.next', fn (string $url): bool => str_contains($url, 'direction=offer')));

        $this->actingAs($admin, 'admin')
            ->get(route('admin.listings.index', ['page' => 2]))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Listings/Index', false)
                ->has('listings.data', 2));
    }

    public function test_an_invalid_filter_value_is_rejected(): void
    {
        $admin = $this->superAdmin();

        $this->actingAs($admin, 'admin')
            ->from(route('admin.listings.index'))
            ->get(route('admin.listings.index', ['status' => 'nonsense']))
            ->assertRedirect(route('admin.listings.index'))
            ->assertSessionHasErrors('status');
    }

    public function test_the_list_query_count_does_not_grow_with_the_row_count(): void
    {
        foreach (range(1, 2) as $number) {
            $this->listing([
                'account_id' => $this->account("few{$number}@massah.test", name: "Few {$number}")->id,
                'brand_id' => $this->brand("Few Brand {$number}")->id,
            ]);
        }

        $service = $this->app->make(ListingQueryService::class);
        $few = $this->countQueries(fn () => ListingResource::collection(
            $service->paginateForAdmin(new ListingFiltersData),
        )->resolve());

        foreach (range(1, 8) as $number) {
            $this->listing([
                'account_id' => $this->account("many{$number}@massah.test", name: "Many {$number}")->id,
                'brand_id' => $this->brand("Many Brand {$number}")->id,
            ]);
        }

        $many = $this->countQueries(fn () => ListingResource::collection(
            $service->paginateForAdmin(new ListingFiltersData),
        )->resolve());

        $this->assertSame($few, $many);
    }

    // -------------------------------------------------------- account search

    public function test_account_search_finds_by_email_or_name_and_exposes_public_ids_only(): void
    {
        $admin = $this->superAdmin();
        $person = $this->account('ahmed@massah.test', name: 'أحمد المساح');
        $this->account('office@massah.test');
        $this->account('hidden@massah.test', active: false, name: 'أحمد المخفي');

        $byName = $this->actingAs($admin, 'admin')
            ->getJson(route('admin.listings.accounts.search', ['q' => 'المساح']))
            ->assertOk()
            ->json('data');

        $this->assertCount(1, $byName);
        $this->assertSame($person->public_id, $byName[0]['public_id']);
        $this->assertSame('أحمد المساح', $byName[0]['display_name']);
        $this->assertSame('individual', $byName[0]['account_type']);
        $this->assertArrayNotHasKey('id', $byName[0]);

        $byEmail = $this->actingAs($admin, 'admin')
            ->getJson(route('admin.listings.accounts.search', ['q' => 'office@']))
            ->assertOk()
            ->json('data');

        $this->assertCount(1, $byEmail);
        // No profile, so the email is the display name.
        $this->assertSame('office@massah.test', $byEmail[0]['display_name']);

        // Inactive accounts never show up in the owner picker.
        $this->assertSame([], $this->actingAs($admin, 'admin')
            ->getJson(route('admin.listings.accounts.search', ['q' => 'المخفي']))
            ->json('data'));
    }

    public function test_account_search_without_a_term_returns_the_20_newest_active_accounts(): void
    {
        $admin = $this->superAdmin();

        foreach (range(1, 21) as $number) {
            $this->account("user{$number}@massah.test");
        }

        $this->account('hidden@massah.test', active: false);

        $emails = array_column($this->actingAs($admin, 'admin')
            ->getJson(route('admin.listings.accounts.search'))
            ->assertOk()
            ->json('data'), 'email');

        $this->assertCount(20, $emails);
        $this->assertSame('user21@massah.test', $emails[0]);
        $this->assertNotContains('user1@massah.test', $emails);
    }

    // --------------------------------------------------------------- helpers

    private function superAdmin(): Admin
    {
        $this->seed(PermissionSeeder::class);
        $this->seed(RoleSeeder::class);

        $admin = $this->admin('owner@massah.test');
        $admin->assignRole(Admin::SUPER_ADMIN_ROLE);

        return $admin;
    }

    private function admin(string $email): Admin
    {
        return $this->app->make(AdminRepositoryInterface::class)->create([
            'name' => 'Admin',
            'email' => $email,
            'password' => 'secret-secret',
            'is_active' => true,
        ]);
    }

    private function account(string $email, bool $active = true, ?string $name = null): Account
    {
        $accounts = $this->app->make(AccountRepositoryInterface::class);

        // WHY: Find-or-create, so helpers that ask for the same seller twice reuse one account.
        $existing = $accounts->findByEmail($email);

        if ($existing !== null) {
            return $existing;
        }

        $account = $accounts->create([
            'account_type' => AccountType::Individual,
            'email' => $email,
            'password' => 'secret-secret',
            'is_active' => $active,
        ]);

        if ($name !== null) {
            $this->app->make(IndividualProfileRepositoryInterface::class)->create([
                'account_id' => $account->id,
                'full_name' => $name,
            ]);
        }

        return $account;
    }

    private function category(
        string $slug = 'total-stations',
        bool $active = true,
        ?int $parentId = null,
        string $name = 'توتال ستيشن',
    ): EquipmentCategory {
        return EquipmentCategory::query()->firstOrCreate(['slug' => $slug], [
            'name_ar' => $name,
            'name_en' => $slug,
            'parent_id' => $parentId,
            'is_active' => $active,
            'sort_order' => ++$this->sequence,
            'icon' => 'compass',
        ]);
    }

    private function brand(string $name, bool $active = true): EquipmentBrand
    {
        return EquipmentBrand::query()->firstOrCreate(['slug' => strtolower(str_replace(' ', '-', $name))], [
            'name' => $name,
            'is_active' => $active,
        ]);
    }

    private function governorate(string $slug = 'cairo', bool $active = true): Governorate
    {
        return Governorate::query()->firstOrCreate(['slug' => $slug], [
            'name_ar' => 'القاهرة',
            'name_en' => $slug,
            'is_active' => $active,
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function listing(array $overrides = []): EquipmentListing
    {
        $this->sequence++;

        // WHY: created_at is not fillable, so it is set separately after the insert.
        $createdAt = $overrides['created_at'] ?? null;
        unset($overrides['created_at']);

        $listing = $this->app->make(ListingRepositoryInterface::class)->create([
            'slug' => 'listing-'.$this->sequence,
            'account_id' => $this->account('seller@massah.test')->id,
            'direction' => ListingDirection::Offer,
            'deal_type' => DealType::Sale,
            'category_id' => $this->category()->id,
            'title' => 'Leica Total Station '.$this->sequence,
            'governorate_id' => $this->governorate()->id,
            'whatsapp_number' => '+201001234567',
            'status' => ListingStatus::Active,
            'published_at' => now(),
            'content_updated_at' => now(),
            ...$overrides,
        ]);

        if ($createdAt !== null) {
            $listing->forceFill(['created_at' => $createdAt])->save();
        }

        return $listing;
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'account_public_id' => $this->account('seller@massah.test')->public_id,
            'direction' => 'offer',
            'deal_type' => 'sale',
            'category_id' => $this->category()->id,
            'brand_id' => null,
            'model_other' => 'TS16',
            'title' => 'Leica TS16 Total Station',
            'description' => 'Barely used.',
            'seo_description' => null,
            'condition' => 'used',
            'manufacture_year' => 2021,
            'governorate_id' => $this->governorate()->id,
            'whatsapp_number' => '+201001234567',
            'status' => 'active',
            ...$overrides,
        ];
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function updatePayload(array $overrides = []): array
    {
        // WHY: The same body as create. The update request must ignore the owner and status it does not allow.
        return $this->payload($overrides);
    }

    private function countQueries(callable $callback): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();

        $callback();

        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    }
}
