<?php

declare(strict_types=1);

namespace Modules\Listings\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Mockery\MockInterface;
use Modules\Accounts\Data\Enums\AccountType;
use Modules\Accounts\Data\Models\Account;
use Modules\Accounts\DataAccess\Contracts\AccountRepositoryInterface;
use Modules\Admins\Data\database\seeders\PermissionSeeder;
use Modules\Admins\Data\database\seeders\RoleSeeder;
use Modules\Admins\Data\Models\Admin;
use Modules\Admins\DataAccess\Contracts\AdminRepositoryInterface;
use Modules\Catalog\Data\Models\Accessory;
use Modules\Catalog\Data\Models\EquipmentBrand;
use Modules\Catalog\Data\Models\EquipmentCategory;
use Modules\Catalog\Data\Models\EquipmentModel;
use Modules\Catalog\Data\Models\Governorate;
use Modules\Listings\Data\Models\EquipmentListing;
use Modules\Listings\DataAccess\Contracts\ListingRepositoryInterface;
use Modules\Listings\DataAccess\Repositories\EloquentListingRepository;
use Modules\Listings\Presentation\Http\Resources\ListingResource;
use RuntimeException;
use Tests\TestCase;

/**
 * V10 listing fields: catalog model, free-text model, serial number, document flags and accessories.
 */
final class ListingV10Test extends TestCase
{
    use RefreshDatabase;

    public function test_create_stores_the_catalog_model_flags_serial_and_accessories(): void
    {
        $admin = $this->superAdmin();
        $model = $this->model('Leica', 'TS07');
        $case = $this->accessory('حقيبة', 'Case');
        $charger = $this->accessory('شاحن', 'Charger');

        $this->actingAs($admin, 'admin')
            ->post(route('admin.listings.store'), $this->payload([
                'brand_id' => $model->brand_id,
                'model_id' => $model->id,
                'model_other' => 'ignored free text',
                'serial_number' => 'SN-12345',
                'has_calibration_certificate' => true,
                'has_warranty' => true,
                'accessories' => [
                    ['id' => $case->id, 'quantity' => 1],
                    ['id' => $charger->id, 'quantity' => 2],
                ],
            ]))
            ->assertSessionHasNoErrors();

        $listing = EquipmentListing::query()->with('accessories')->firstOrFail();

        $this->assertSame($model->id, $listing->model_id);
        // WHY: When a catalog model is chosen, the free-text model is dropped so the two never disagree.
        $this->assertNull($listing->model_other);
        $this->assertSame('SN-12345', $listing->serial_number);
        $this->assertTrue($listing->has_calibration_certificate);
        $this->assertTrue($listing->has_warranty);
        $this->assertSame(
            [$case->id => 1, $charger->id => 2],
            $listing->accessories->pluck('pivot.quantity', 'id')->map(fn ($q) => (int) $q)->all(),
        );
    }

    public function test_a_free_text_model_is_stored_when_no_catalog_model_is_chosen(): void
    {
        $admin = $this->superAdmin();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.listings.store'), $this->payload(['model_other' => 'Old Theodolite']))
            ->assertSessionHasNoErrors();

        $listing = EquipmentListing::query()->firstOrFail();

        $this->assertNull($listing->model_id);
        $this->assertSame('Old Theodolite', $listing->model_other);
        $this->assertFalse($listing->has_warranty);
        $this->assertFalse($listing->has_calibration_certificate);
    }

    public function test_a_model_from_another_brand_is_rejected(): void
    {
        $admin = $this->superAdmin();
        $model = $this->model('Leica', 'TS07');
        $trimble = $this->brand('Trimble');

        $this->actingAs($admin, 'admin')
            ->from(route('admin.listings.create'))
            ->post(route('admin.listings.store'), $this->payload([
                'brand_id' => $trimble->id,
                'model_id' => $model->id,
            ]))
            ->assertSessionHasErrors('model_id');

        $this->assertSame(0, EquipmentListing::query()->count());
    }

    public function test_a_model_needs_a_brand(): void
    {
        $admin = $this->superAdmin();
        $model = $this->model('Leica', 'TS07');

        $this->actingAs($admin, 'admin')
            ->from(route('admin.listings.create'))
            ->post(route('admin.listings.store'), $this->payload(['brand_id' => null, 'model_id' => $model->id]))
            ->assertSessionHasErrors('brand_id');
    }

    public function test_an_inactive_model_is_rejected(): void
    {
        $admin = $this->superAdmin();
        $model = $this->model('Leica', 'TS07', active: false);

        $this->actingAs($admin, 'admin')
            ->from(route('admin.listings.create'))
            ->post(route('admin.listings.store'), $this->payload([
                'brand_id' => $model->brand_id,
                'model_id' => $model->id,
            ]))
            ->assertSessionHasErrors('model_id');
    }

    public function test_invalid_accessories_are_rejected(): void
    {
        $admin = $this->superAdmin();
        $case = $this->accessory('حقيبة', 'Case');
        $retired = $this->accessory('قديم', 'Retired', active: false);

        $cases = [
            'inactive' => [[['id' => $retired->id, 'quantity' => 1]], 'accessories.0.id'],
            'unknown' => [[['id' => 9999, 'quantity' => 1]], 'accessories.0.id'],
            'duplicate' => [[['id' => $case->id, 'quantity' => 1], ['id' => $case->id, 'quantity' => 2]], 'accessories.0.id'],
            'zero quantity' => [[['id' => $case->id, 'quantity' => 0]], 'accessories.0.quantity'],
            'huge quantity' => [[['id' => $case->id, 'quantity' => 100]], 'accessories.0.quantity'],
        ];

        foreach ($cases as $label => [$accessories, $errorKey]) {
            $this->actingAs($admin, 'admin')
                ->from(route('admin.listings.create'))
                ->post(route('admin.listings.store'), $this->payload(['accessories' => $accessories]))
                ->assertSessionHasErrors($errorKey, "case: {$label}");
        }

        $this->assertSame(0, EquipmentListing::query()->count());
    }

    public function test_update_replaces_and_clears_accessories(): void
    {
        $admin = $this->superAdmin();
        $case = $this->accessory('حقيبة', 'Case');
        $charger = $this->accessory('شاحن', 'Charger');
        $listing = $this->listing();
        $listing->accessories()->sync([$case->id => ['quantity' => 1]]);

        $this->actingAs($admin, 'admin')
            ->put(route('admin.listings.update', $listing), $this->payload([
                'accessories' => [['id' => $charger->id, 'quantity' => 3]],
            ]))
            ->assertSessionHasNoErrors();

        $this->assertSame([$charger->id => 3], $this->pivot($listing));

        // An empty list removes every accessory.
        $this->actingAs($admin, 'admin')
            ->put(route('admin.listings.update', $listing), $this->payload(['accessories' => []]))
            ->assertSessionHasNoErrors();

        $this->assertSame([], $this->pivot($listing));
    }

    public function test_update_keeps_a_model_and_accessory_that_were_deactivated_later(): void
    {
        $admin = $this->superAdmin();
        $model = $this->model('Leica', 'TS07', active: false);
        $otherModel = $this->model('Leica', 'TS09', active: false);
        $case = $this->accessory('حقيبة', 'Case', active: false);
        $charger = $this->accessory('شاحن', 'Charger', active: false);
        $listing = $this->listing(['brand_id' => $model->brand_id, 'model_id' => $model->id]);
        $listing->accessories()->sync([$case->id => ['quantity' => 1]]);

        $this->actingAs($admin, 'admin')
            ->put(route('admin.listings.update', $listing), $this->payload([
                'brand_id' => $model->brand_id,
                'model_id' => $model->id,
                'accessories' => [['id' => $case->id, 'quantity' => 2]],
            ]))
            ->assertSessionHasNoErrors();

        $this->assertSame($model->id, $listing->refresh()->model_id);
        $this->assertSame([$case->id => 2], $this->pivot($listing));

        // Other inactive rows are still rejected, and so is the listing's own model under another brand.
        $this->actingAs($admin, 'admin')
            ->put(route('admin.listings.update', $listing), $this->payload([
                'brand_id' => $model->brand_id,
                'model_id' => $otherModel->id,
                'accessories' => [['id' => $charger->id, 'quantity' => 1]],
            ]))
            ->assertSessionHasErrors(['model_id', 'accessories.0.id']);

        $this->actingAs($admin, 'admin')
            ->put(route('admin.listings.update', $listing), $this->payload([
                'brand_id' => $this->brand('Trimble')->id,
                'model_id' => $model->id,
            ]))
            ->assertSessionHasErrors('model_id');
    }

    public function test_the_serial_number_is_only_shown_to_admins_who_can_view_listings(): void
    {
        $admin = $this->superAdmin();
        $listing = $this->listing(['serial_number' => 'SN-SECRET']);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.listings.edit', $listing))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Listings/Edit')
                ->where('listing.serial_number', 'SN-SECRET'));

        // A request with no admin behind it (a future public page) must never see it.
        $anonymous = (new ListingResource($listing))->resolve(Request::create('/'));

        $this->assertArrayNotHasKey('serial_number', $anonymous);
        $this->assertArrayNotHasKey('id', $anonymous);
    }

    public function test_the_resource_falls_back_to_the_free_text_model_name(): void
    {
        $withFreeText = $this->listing(['model_other' => 'Old Theodolite']);
        $model = $this->model('Leica', 'TS07');
        $withModel = $this->listing(['brand_id' => $model->brand_id, 'model_id' => $model->id]);
        $withModel->load('model');

        $this->assertSame('Old Theodolite', (new ListingResource($withFreeText))->resolve(Request::create('/'))['model_name']);
        $this->assertSame('TS07', (new ListingResource($withModel))->resolve(Request::create('/'))['model_name']);
    }

    public function test_the_form_options_list_active_models_and_accessories_only(): void
    {
        $admin = $this->superAdmin();
        $this->model('Leica', 'TS07');
        $this->model('Leica', 'Old', active: false);
        $this->accessory('حقيبة', 'Case');
        $this->accessory('قديم', 'Retired', active: false);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.listings.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('options.models', 1)
                ->where('options.models.0.name', 'TS07')
                ->has('options.accessories', 1)
                ->where('options.accessories.0.name_en', 'Case'));
    }

    // --------------------------------------------------------------- helpers

    public function test_a_typed_model_is_added_to_the_brand_catalog_on_save(): void
    {
        $admin = $this->superAdmin();
        $leica = $this->brand('Leica');
        $category = $this->category();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.listings.store'), $this->payload([
                'brand_id' => $leica->id,
                'model_other' => 'BLK360',
            ]))
            ->assertSessionHasNoErrors();

        $listing = EquipmentListing::query()->firstOrFail();
        $model = EquipmentModel::query()->where('brand_id', $leica->id)->firstOrFail();

        $this->assertSame('BLK360', $model->name);
        $this->assertSame($category->id, $model->category_id);
        $this->assertTrue($model->is_active);
        $this->assertSame($model->id, $listing->model_id);
        $this->assertNull($listing->model_other);
    }

    public function test_the_same_model_typed_differently_reuses_one_catalog_row(): void
    {
        $admin = $this->superAdmin();
        $leica = $this->brand('Leica');

        foreach (['BLK360', 'blk360', '  BLK   360 '] as $typed) {
            $this->actingAs($admin, 'admin')
                ->post(route('admin.listings.store'), $this->payload([
                    'brand_id' => $leica->id,
                    'model_other' => $typed,
                ]))
                ->assertSessionHasNoErrors();
        }

        $this->assertSame(1, EquipmentModel::query()->count());
        $this->assertSame(3, EquipmentListing::query()->whereNotNull('model_id')->count());
    }

    public function test_the_same_name_under_another_brand_is_a_separate_model(): void
    {
        $admin = $this->superAdmin();
        $this->model('Leica', 'S7');
        $trimble = $this->brand('Trimble');

        $this->actingAs($admin, 'admin')
            ->post(route('admin.listings.store'), $this->payload([
                'brand_id' => $trimble->id,
                'model_other' => 'S7',
            ]))
            ->assertSessionHasNoErrors();

        $this->assertSame(2, EquipmentModel::query()->where('name', 'S7')->count());
    }

    public function test_a_model_picked_from_the_list_adds_nothing_to_the_catalog(): void
    {
        $admin = $this->superAdmin();
        $model = $this->model('Leica', 'TS07');

        $this->actingAs($admin, 'admin')
            ->post(route('admin.listings.store'), $this->payload([
                'brand_id' => $model->brand_id,
                'model_id' => $model->id,
                'model_other' => 'ignored',
            ]))
            ->assertSessionHasNoErrors();

        // WHY: The picked model wins, so the typed text must not create a second model.
        $this->assertSame(1, EquipmentModel::query()->count());
        $this->assertSame($model->id, EquipmentListing::query()->firstOrFail()->model_id);
    }

    public function test_typed_text_without_a_brand_stays_free_text(): void
    {
        $admin = $this->superAdmin();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.listings.store'), $this->payload([
                'brand_id' => null,
                'model_other' => 'Old Theodolite',
            ]))
            ->assertSessionHasNoErrors();

        $listing = EquipmentListing::query()->firstOrFail();

        $this->assertSame(0, EquipmentModel::query()->count());
        $this->assertNull($listing->model_id);
        $this->assertSame('Old Theodolite', $listing->model_other);
    }

    public function test_an_invalid_listing_adds_no_model_to_the_catalog(): void
    {
        $admin = $this->superAdmin();
        $case = $this->accessory('حقيبة', 'Case');
        $leica = $this->brand('Leica');

        $this->actingAs($admin, 'admin')
            ->from(route('admin.listings.create'))
            ->post(route('admin.listings.store'), $this->payload([
                'brand_id' => $leica->id,
                'model_other' => 'BLK360',
                'accessories' => [['id' => $case->id, 'quantity' => 0]],
            ]))
            ->assertSessionHasErrors('accessories.0.quantity');

        $this->assertSame(0, EquipmentModel::query()->count());
    }

    public function test_a_listing_that_fails_after_its_model_was_added_leaves_no_model_behind(): void
    {
        $this->withoutExceptionHandling();

        $admin = $this->superAdmin();
        $leica = $this->brand('Leica');

        // The model is added first, then the accessories are synced, all in one transaction.
        // Make the accessory sync fail, so the model has to roll back with it.
        $real = $this->app->make(EloquentListingRepository::class);
        $this->mock(ListingRepositoryInterface::class, function (MockInterface $mock) use ($real): void {
            $mock->shouldReceive('create')->andReturnUsing(fn (array $attributes) => $real->create($attributes));
            $mock->shouldReceive('slugExists')->andReturnUsing(fn (string $slug) => $real->slugExists($slug));
            $mock->shouldReceive('syncAccessories')->once()->andThrow(new RuntimeException('disk full'));
        });

        try {
            $this->actingAs($admin, 'admin')
                ->post(route('admin.listings.store'), $this->payload([
                    'brand_id' => $leica->id,
                    'model_other' => 'BLK360',
                ]));

            $this->fail('The photo step was expected to fail.');
        } catch (RuntimeException $exception) {
            $this->assertSame('disk full', $exception->getMessage());
        }

        $this->assertSame(0, EquipmentModel::query()->count());
        $this->assertSame(0, EquipmentListing::query()->count());
    }

    public function test_updating_a_legacy_listing_with_a_brand_promotes_its_free_text_model(): void
    {
        $admin = $this->superAdmin();
        $leica = $this->brand('Leica');
        $listing = $this->listing(['model_other' => 'BLK360']);

        $this->actingAs($admin, 'admin')
            ->put(route('admin.listings.update', $listing), $this->payload([
                'brand_id' => $leica->id,
                'model_other' => 'BLK360',
            ]))
            ->assertSessionHasNoErrors();

        $model = EquipmentModel::query()->where('brand_id', $leica->id)->firstOrFail();
        $listing->refresh();

        $this->assertSame('BLK360', $model->name);
        $this->assertSame($model->id, $listing->model_id);
        $this->assertNull($listing->model_other);
    }

    public function test_an_update_that_picks_a_catalog_model_adds_nothing(): void
    {
        $admin = $this->superAdmin();
        $model = $this->model('Leica', 'TS07');
        $listing = $this->listing();

        $this->actingAs($admin, 'admin')
            ->put(route('admin.listings.update', $listing), $this->payload([
                'brand_id' => $model->brand_id,
                'model_id' => $model->id,
            ]))
            ->assertSessionHasNoErrors();

        $this->assertSame(1, EquipmentModel::query()->count());
        $this->assertSame($model->id, $listing->refresh()->model_id);
    }

    /**
     * @return array<int, int>
     */
    private function pivot(EquipmentListing $listing): array
    {
        return $listing->accessories()->get()->pluck('pivot.quantity', 'id')->map(fn ($q) => (int) $q)->all();
    }

    private function superAdmin(): Admin
    {
        $this->seed(PermissionSeeder::class);
        $this->seed(RoleSeeder::class);

        $admin = $this->app->make(AdminRepositoryInterface::class)->create([
            'name' => 'Admin',
            'email' => 'owner@massah.test',
            'password' => 'secret-secret',
            'is_active' => true,
        ]);
        $admin->assignRole(Admin::SUPER_ADMIN_ROLE);

        return $admin;
    }

    private function account(): Account
    {
        $accounts = $this->app->make(AccountRepositoryInterface::class);

        return $accounts->findByEmail('seller@massah.test') ?? $accounts->create([
            'account_type' => AccountType::Individual,
            'email' => 'seller@massah.test',
            'password' => 'secret-secret',
            'is_active' => true,
        ]);
    }

    private function category(): EquipmentCategory
    {
        return EquipmentCategory::query()->firstOrCreate(['slug' => 'total-stations'], [
            'name_ar' => 'توتال ستيشن',
            'name_en' => 'Total Stations',
            'is_active' => true,
            'sort_order' => 1,
            'icon' => 'total-station',
        ]);
    }

    private function governorate(): Governorate
    {
        return Governorate::query()->firstOrCreate(['slug' => 'cairo'], [
            'name_ar' => 'القاهرة',
            'name_en' => 'Cairo',
            'is_active' => true,
        ]);
    }

    private function brand(string $name): EquipmentBrand
    {
        return EquipmentBrand::query()->firstOrCreate(['slug' => strtolower($name)], [
            'name' => $name,
            'is_active' => true,
        ]);
    }

    private function model(string $brandName, string $name, bool $active = true): EquipmentModel
    {
        return EquipmentModel::query()->create([
            'brand_id' => $this->brand($brandName)->id,
            'category_id' => $this->category()->id,
            'name' => $name,
            'slug' => strtolower($brandName.'-'.$name),
            'is_active' => $active,
        ]);
    }

    private function accessory(string $nameAr, string $nameEn, bool $active = true): Accessory
    {
        return Accessory::query()->create([
            'name_ar' => $nameAr,
            'name_en' => $nameEn,
            'slug' => strtolower($nameEn),
            'is_active' => $active,
            'sort_order' => 0,
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function listing(array $attributes = []): EquipmentListing
    {
        return EquipmentListing::query()->forceCreate([
            'public_id' => (string) Str::ulid(),
            'slug' => 'listing-'.strtolower((string) Str::ulid()),
            'account_id' => $this->account()->id,
            'direction' => 'offer',
            'deal_type' => 'sale',
            'category_id' => $this->category()->id,
            'title' => 'Leica Total Station',
            'governorate_id' => $this->governorate()->id,
            'whatsapp_number' => '+201001234567',
            'status' => 'active',
            'published_at' => now(),
            'content_updated_at' => now(),
            ...$attributes,
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'account_public_id' => $this->account()->public_id,
            'direction' => 'offer',
            'deal_type' => 'sale',
            'category_id' => $this->category()->id,
            'brand_id' => null,
            'title' => 'Leica TS07 Total Station',
            'description' => 'Barely used.',
            'condition' => 'used',
            'manufacture_year' => 2021,
            'governorate_id' => $this->governorate()->id,
            'whatsapp_number' => '+201001234567',
            'status' => 'active',
            ...$overrides,
        ];
    }
}
