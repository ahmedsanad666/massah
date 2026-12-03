<?php

declare(strict_types=1);

namespace Modules\Listings\Tests\Feature;

use Closure;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Accounts\Data\Enums\AccountType;
use Modules\Accounts\Data\Models\Account;
use Modules\Accounts\DataAccess\Contracts\AccountRepositoryInterface;
use Modules\Admins\Data\database\seeders\PermissionSeeder;
use Modules\Admins\Data\database\seeders\RoleSeeder;
use Modules\Admins\Data\Models\Admin;
use Modules\Admins\DataAccess\Contracts\AdminRepositoryInterface;
use Modules\Catalog\Data\Models\EquipmentCategory;
use Modules\Catalog\Data\Models\Governorate;
use Modules\Core\Enums\Permission;
use Modules\Listings\Business\Actions\AddListingPhotosAction;
use Modules\Listings\Business\DTOs\AddListingPhotosData;
use Modules\Listings\Business\Exceptions\ListingRuleException;
use Modules\Listings\Data\Enums\DealType;
use Modules\Listings\Data\Enums\ListingDirection;
use Modules\Listings\Data\Enums\ListingStatus;
use Modules\Listings\Data\Models\EquipmentListing;
use Modules\Listings\DataAccess\Contracts\ListingRepositoryInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Tests\TestCase;

final class ListingPhotoAdminTest extends TestCase
{
    use RefreshDatabase;

    private int $sequence = 0;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    // ---------------------------------------------------------------- access

    public function test_guest_is_redirected_to_admin_login(): void
    {
        $listing = $this->listing();

        $this->post(route('admin.listings.photos.store', $listing), ['photos' => [$this->image()]])
            ->assertRedirect(route('admin.login'));
    }

    public function test_only_the_edit_permission_unlocks_photo_actions(): void
    {
        $this->seed(PermissionSeeder::class);

        $listing = $this->listing();
        $this->addPhotos($listing, 2);
        $uuid = $this->photoUuids($listing)[0];

        $viewer = $this->admin('viewer@massah.test');
        $viewer->givePermissionTo(Permission::ListingsView->value, Permission::ListingsCreate->value, Permission::ListingsModerate->value);

        $this->actingAs($viewer, 'admin')
            ->post(route('admin.listings.photos.store', $listing), ['photos' => [$this->image()]])
            ->assertForbidden();
        $this->actingAs($viewer, 'admin')
            ->put(route('admin.listings.photos.reorder', $listing), ['order' => array_reverse($this->photoUuids($listing))])
            ->assertForbidden();
        $this->actingAs($viewer, 'admin')
            ->delete(route('admin.listings.photos.destroy', [$listing, $uuid]))
            ->assertForbidden();

        $this->assertSame(2, $this->photoCount($listing));

        $editor = $this->admin('editor@massah.test');
        $editor->givePermissionTo(Permission::ListingsEdit->value);

        $this->actingAs($editor, 'admin')
            ->post(route('admin.listings.photos.store', $listing), ['photos' => [$this->image()]])
            ->assertRedirect();

        $this->assertSame(3, $this->photoCount($listing));
    }

    // ---------------------------------------------------------------- add

    public function test_it_adds_one_photo_with_conversions_and_a_generated_file_name(): void
    {
        $listing = $this->listing();

        $this->actingAs($this->superAdmin(), 'admin')
            ->post(route('admin.listings.photos.store', $listing), [
                'photos' => [UploadedFile::fake()->image('My Total Station.jpg', 800, 600)],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        /** @var Media $photo */
        $photo = $listing->refresh()->getFirstMedia(EquipmentListing::PHOTOS);

        $this->assertSame('My Total Station', $photo->name);
        $this->assertMatchesRegularExpression('/^[0-9a-z]{26}\.jpg$/', $photo->file_name);
        $this->assertTrue(Str::isUuid($photo->uuid));
        Storage::disk('public')->assertExists($photo->getPathRelativeToRoot());
        Storage::disk('public')->assertExists($photo->getPathRelativeToRoot('thumb'));
        Storage::disk('public')->assertExists($photo->getPathRelativeToRoot('medium'));
    }

    public function test_it_adds_several_photos_in_one_request_in_upload_order(): void
    {
        $listing = $this->listing();

        $this->actingAs($this->superAdmin(), 'admin')
            ->post(route('admin.listings.photos.store', $listing), [
                'photos' => [
                    UploadedFile::fake()->image('first.jpg', 400, 400),
                    UploadedFile::fake()->image('second.png', 400, 400),
                    UploadedFile::fake()->image('third.webp', 400, 400),
                ],
            ])
            ->assertRedirect();

        $names = $this->photoNames($listing);

        $this->assertSame(['first', 'second', 'third'], $names);
    }

    public function test_the_stored_original_is_shrunk_to_two_thousand_pixels(): void
    {
        $listing = $this->listing();

        $this->actingAs($this->superAdmin(), 'admin')
            ->post(route('admin.listings.photos.store', $listing), [
                'photos' => [
                    UploadedFile::fake()->image('wide.jpg', 3000, 1500),
                    UploadedFile::fake()->image('tall.jpg', 1200, 2600),
                    UploadedFile::fake()->image('small.jpg', 800, 600),
                ],
            ])
            ->assertRedirect();

        $sizes = $listing->refresh()->getMedia(EquipmentListing::PHOTOS)
            ->map(fn (Media $media): array => array_slice((array) getimagesize($media->getPath()), 0, 2))
            ->all();

        $this->assertSame([[2000, 1000], [923, 2000], [800, 600]], $sizes);
    }

    public function test_exif_metadata_such_as_gps_is_stripped_from_the_stored_original(): void
    {
        $listing = $this->listing();

        $this->actingAs($this->superAdmin(), 'admin')
            ->post(route('admin.listings.photos.store', $listing), [
                'photos' => [UploadedFile::fake()->createWithContent('gps.jpg', $this->jpegWithSecret('SECRET-GPS-POSITION'))],
            ])
            ->assertRedirect();

        $stored = (string) file_get_contents($listing->refresh()->getFirstMedia(EquipmentListing::PHOTOS)?->getPath() ?? '');

        $this->assertNotSame('', $stored);
        $this->assertStringNotContainsString('SECRET-GPS-POSITION', $stored);
    }

    // ---------------------------------------------------------------- limit

    public function test_a_listing_can_hold_exactly_ten_photos(): void
    {
        $listing = $this->listing();
        $this->addPhotos($listing, 9);

        $this->actingAs($this->superAdmin(), 'admin')
            ->post(route('admin.listings.photos.store', $listing), ['photos' => [$this->image()]])
            ->assertSessionHasNoErrors();

        $this->assertSame(10, $this->photoCount($listing));
    }

    public function test_the_eleventh_photo_is_rejected_and_the_oldest_is_kept(): void
    {
        $listing = $this->listing();
        $this->addPhotos($listing, 10);
        $before = $this->photoUuids($listing);

        $this->actingAs($this->superAdmin(), 'admin')
            ->post(route('admin.listings.photos.store', $listing), ['photos' => [$this->image()]])
            ->assertSessionHasErrors(['photos' => 'وصل الإعلان للحد الأقصى وهو 10 صور. احذف صورة قبل إضافة غيرها.']);

        $this->assertSame($before, $this->photoUuids($listing));
    }

    public function test_a_batch_that_does_not_fit_is_rejected_as_a_whole(): void
    {
        $listing = $this->listing();
        $this->addPhotos($listing, 8);
        $before = $this->photoUuids($listing);

        $this->actingAs($this->superAdmin(), 'admin')
            ->post(route('admin.listings.photos.store', $listing), ['photos' => [$this->image(), $this->image(), $this->image()]])
            ->assertSessionHasErrors(['photos' => 'الحد الأقصى 10 صور. يمكنك إضافة 2 صورة أخرى فقط.']);

        $this->assertSame($before, $this->photoUuids($listing));
    }

    public function test_more_than_ten_files_in_one_request_are_rejected(): void
    {
        $listing = $this->listing();

        $this->actingAs($this->superAdmin(), 'admin')
            ->post(route('admin.listings.photos.store', $listing), [
                'photos' => array_map(fn (): UploadedFile => $this->image(), range(1, 11)),
            ])
            ->assertSessionHasErrors('photos');

        $this->assertSame(0, $this->photoCount($listing));
    }

    // ------------------------------------------------------------ validation

    /**
     * @return array<string, array{0: Closure(): UploadedFile, 1: string}>
     */
    public static function invalidFiles(): array
    {
        return [
            'not an image' => [fn (): UploadedFile => UploadedFile::fake()->createWithContent('a.jpg', 'plain text'), 'photos.0'],
            'pdf' => [fn (): UploadedFile => UploadedFile::fake()->create('a.pdf', 100, 'application/pdf'), 'photos.0'],
            'gif' => [fn (): UploadedFile => UploadedFile::fake()->image('a.gif', 400, 400), 'photos.0'],
            'svg' => [fn (): UploadedFile => UploadedFile::fake()->createWithContent('a.svg', '<svg xmlns="http://www.w3.org/2000/svg" width="400" height="400"></svg>'), 'photos.0'],
            'over 5 MB' => [fn (): UploadedFile => UploadedFile::fake()->image('a.jpg', 800, 600)->size(5121), 'photos.0'],
            'too narrow' => [fn (): UploadedFile => UploadedFile::fake()->image('a.jpg', 200, 600), 'photos.0'],
            'too short' => [fn (): UploadedFile => UploadedFile::fake()->image('a.jpg', 600, 200), 'photos.0'],
            'too wide' => [fn (): UploadedFile => UploadedFile::fake()->image('a.jpg', 6001, 400), 'photos.0'],
        ];
    }

    /**
     * @param  Closure(): UploadedFile  $file
     */
    #[DataProvider('invalidFiles')]
    public function test_invalid_files_are_rejected(Closure $file, string $errorKey): void
    {
        $listing = $this->listing();

        $this->actingAs($this->superAdmin(), 'admin')
            ->post(route('admin.listings.photos.store', $listing), ['photos' => [$file()]])
            ->assertSessionHasErrors($errorKey);

        $this->assertSame(0, $this->photoCount($listing));
    }

    public function test_the_photos_field_is_required_on_the_photo_endpoint(): void
    {
        $listing = $this->listing();
        $admin = $this->superAdmin();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.listings.photos.store', $listing), [])
            ->assertSessionHasErrors('photos');

        $this->actingAs($admin, 'admin')
            ->post(route('admin.listings.photos.store', $listing), ['photos' => []])
            ->assertSessionHasErrors('photos');
    }

    public function test_one_bad_file_rejects_the_whole_request(): void
    {
        $listing = $this->listing();

        $this->actingAs($this->superAdmin(), 'admin')
            ->post(route('admin.listings.photos.store', $listing), [
                'photos' => [$this->image(), UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')],
            ])
            ->assertSessionHasErrors('photos.1');

        $this->assertSame(0, $this->photoCount($listing));
    }

    // ---------------------------------------------------------------- remove

    public function test_it_removes_a_photo_by_uuid_and_keeps_the_rest_in_order(): void
    {
        $listing = $this->listing();
        $this->addPhotos($listing, 3);
        [$first, $second, $third] = $this->photoUuids($listing);

        $this->actingAs($this->superAdmin(), 'admin')
            ->delete(route('admin.listings.photos.destroy', [$listing, $second]))
            ->assertRedirect()
            ->assertSessionHas('success', 'تم حذف الصورة.');

        $this->assertSame([$first, $third], $this->photoUuids($listing));
    }

    public function test_removing_a_photo_deletes_its_files(): void
    {
        $listing = $this->listing();
        $this->addPhotos($listing, 1);

        /** @var Media $photo */
        $photo = $listing->getFirstMedia(EquipmentListing::PHOTOS);
        $original = $photo->getPathRelativeToRoot();
        $thumb = $photo->getPathRelativeToRoot('thumb');

        $this->actingAs($this->superAdmin(), 'admin')
            ->delete(route('admin.listings.photos.destroy', [$listing, $photo->uuid]))
            ->assertRedirect();

        Storage::disk('public')->assertMissing($original);
        Storage::disk('public')->assertMissing($thumb);
    }

    public function test_another_listings_photo_cannot_be_removed(): void
    {
        $mine = $this->listing();
        $other = $this->listing();
        $this->addPhotos($other, 1);
        $foreignUuid = $this->photoUuids($other)[0];

        $this->actingAs($this->superAdmin(), 'admin')
            ->delete(route('admin.listings.photos.destroy', [$mine, $foreignUuid]))
            ->assertNotFound();

        $this->assertSame(1, $this->photoCount($other));
    }

    public function test_a_photo_identifier_must_be_a_uuid(): void
    {
        $listing = $this->listing();
        $this->addPhotos($listing, 1);

        // WHY: The internal media id must never work as a URL identifier.
        $internalId = (string) $listing->getFirstMedia(EquipmentListing::PHOTOS)?->id;

        $this->actingAs($this->superAdmin(), 'admin')
            ->delete(route('admin.listings.photos.destroy', [$listing, $internalId]))
            ->assertNotFound();

        $this->assertSame(1, $this->photoCount($listing));
    }

    // ---------------------------------------------------------------- reorder

    public function test_reordering_changes_the_cover(): void
    {
        $listing = $this->listing();
        $this->addPhotos($listing, 3);
        [$first, $second, $third] = $this->photoUuids($listing);

        $this->actingAs($this->superAdmin(), 'admin')
            ->put(route('admin.listings.photos.reorder', $listing), ['order' => [$third, $first, $second]])
            ->assertRedirect()
            ->assertSessionHas('success', 'تم تحديث ترتيب الصور.');

        $this->assertSame([$third, $first, $second], $this->photoUuids($listing));
    }

    /**
     * @return array<string, array{0: Closure(list<string>): array<int, string>}>
     */
    public static function invalidOrders(): array
    {
        return [
            'missing one' => [fn (array $uuids): array => array_slice($uuids, 0, 2)],
            'extra unknown uuid' => [fn (array $uuids): array => [...$uuids, '9b0c1f0e-3f5b-4c35-9d1e-7a6a0d6a4a11']],
            'unknown replaces one' => [fn (array $uuids): array => [$uuids[0], $uuids[1], '9b0c1f0e-3f5b-4c35-9d1e-7a6a0d6a4a11']],
            'repeated uuid' => [fn (array $uuids): array => [$uuids[0], $uuids[0], $uuids[1]]],
        ];
    }

    /**
     * @param  Closure(list<string>): array<int, string>  $build
     */
    #[DataProvider('invalidOrders')]
    public function test_an_order_that_is_not_the_current_set_is_rejected(Closure $build): void
    {
        $listing = $this->listing();
        $this->addPhotos($listing, 3);
        $before = $this->photoUuids($listing);

        $this->actingAs($this->superAdmin(), 'admin')
            ->put(route('admin.listings.photos.reorder', $listing), ['order' => $build($before)])
            ->assertSessionHasErrors('order');

        $this->assertSame($before, $this->photoUuids($listing));
    }

    public function test_the_order_field_is_required(): void
    {
        $listing = $this->listing();
        $this->addPhotos($listing, 2);

        $this->actingAs($this->superAdmin(), 'admin')
            ->put(route('admin.listings.photos.reorder', $listing), [])
            ->assertSessionHasErrors('order');
    }

    // ------------------------------------------------------- content_updated_at

    public function test_every_photo_change_bumps_content_updated_at(): void
    {
        $admin = $this->superAdmin();
        $listing = $this->listing();
        $this->addPhotos($listing, 2);
        [$first, $second] = $this->photoUuids($listing);

        $this->travel(1)->hours();
        $this->actingAs($admin, 'admin')
            ->post(route('admin.listings.photos.store', $listing), ['photos' => [$this->image()]]);
        $afterAdd = $listing->refresh()->content_updated_at;
        $this->assertNotNull($afterAdd);
        $this->assertTrue($afterAdd->gt(now()->subMinute()));

        $this->travel(1)->hours();
        $this->actingAs($admin, 'admin')
            ->put(route('admin.listings.photos.reorder', $listing), ['order' => [$second, $first, $this->photoUuids($listing)[2]]]);
        $afterReorder = $listing->refresh()->content_updated_at;
        $this->assertNotNull($afterReorder);
        $this->assertTrue($afterReorder->gt($afterAdd));

        $this->travel(1)->hours();
        $this->actingAs($admin, 'admin')
            ->delete(route('admin.listings.photos.destroy', [$listing, $first]));
        $afterDelete = $listing->refresh()->content_updated_at;
        $this->assertNotNull($afterDelete);
        $this->assertTrue($afterDelete->gt($afterReorder));
    }

    public function test_a_failed_add_does_not_touch_content_updated_at(): void
    {
        $listing = $this->listing();
        $this->addPhotos($listing, 10);
        $before = $listing->refresh()->content_updated_at;

        $this->travel(1)->hours();
        $this->actingAs($this->superAdmin(), 'admin')
            ->post(route('admin.listings.photos.store', $listing), ['photos' => [$this->image()]]);

        $this->assertTrue($listing->refresh()->content_updated_at?->equalTo($before) ?? false);
    }

    // ------------------------------------------------------ create with photos

    public function test_create_can_attach_photos_in_the_same_request(): void
    {
        $this->actingAs($this->superAdmin(), 'admin')
            ->post(route('admin.listings.store'), $this->payload([
                'photos' => [
                    UploadedFile::fake()->image('front.jpg', 500, 500),
                    UploadedFile::fake()->image('back.jpg', 500, 500),
                ],
            ]))
            ->assertRedirect(route('admin.listings.index'));

        $listing = EquipmentListing::query()->firstOrFail();

        $this->assertSame(['front', 'back'], $this->photoNames($listing));
    }

    public function test_create_without_photos_still_works(): void
    {
        $this->actingAs($this->superAdmin(), 'admin')
            ->post(route('admin.listings.store'), $this->payload())
            ->assertRedirect(route('admin.listings.index'));

        $this->assertSame(0, $this->photoCount(EquipmentListing::query()->firstOrFail()));
    }

    public function test_create_with_an_invalid_photo_creates_nothing(): void
    {
        $this->actingAs($this->superAdmin(), 'admin')
            ->post(route('admin.listings.store'), $this->payload([
                'photos' => [UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')],
            ]))
            ->assertSessionHasErrors('photos.0');

        $this->assertSame(0, EquipmentListing::query()->count());
        $this->assertSame(0, Media::query()->count());
    }

    public function test_the_action_enforces_the_limit_even_without_the_request_rules(): void
    {
        // WHY: The request already caps at 10, but the Action is also used by other callers (create flow, future API).
        $listing = $this->listing();
        $this->addPhotos($listing, 10);

        $this->expectException(ListingRuleException::class);

        try {
            $this->app->make(AddListingPhotosAction::class)
                ->execute($listing, new AddListingPhotosData([$this->image()]));
        } finally {
            $this->assertSame(10, $this->photoCount($listing));
        }
    }

    // ---------------------------------------------------------------- deleted

    public function test_photo_routes_return_404_for_a_soft_deleted_listing(): void
    {
        $listing = $this->listing();
        $this->addPhotos($listing, 1);
        $uuid = $this->photoUuids($listing)[0];
        $listing->delete();

        $admin = $this->superAdmin();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.listings.photos.store', $listing), ['photos' => [$this->image()]])
            ->assertNotFound();
        $this->actingAs($admin, 'admin')
            ->put(route('admin.listings.photos.reorder', $listing), ['order' => [$uuid]])
            ->assertNotFound();
        $this->actingAs($admin, 'admin')
            ->delete(route('admin.listings.photos.destroy', [$listing, $uuid]))
            ->assertNotFound();
    }

    // ---------------------------------------------------------------- resource

    public function test_the_edit_page_exposes_photos_without_internal_ids(): void
    {
        $listing = $this->listing();
        $this->addPhotos($listing, 2);
        $media = $listing->getMedia(EquipmentListing::PHOTOS);

        $this->actingAs($this->superAdmin(), 'admin')
            ->get(route('admin.listings.edit', $listing))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Listings/Edit', false)
                ->has('listing.photos', 2)
                ->where('listing.photos.0.uuid', $media[0]->uuid)
                ->where('listing.photos.0.position', 1)
                ->where('listing.photos.1.position', 2)
                ->where('listing.cover_thumb_url', $media[0]->getUrl('thumb'))
                ->has('listing.photos.0.url')
                ->has('listing.photos.0.thumb_url')
                ->has('listing.photos.0.size')
                ->missing('listing.photos.0.id')
                ->missing('listing.photos.0.model_id'));
    }

    public function test_the_index_rows_carry_the_cover_and_a_listing_without_photos_has_none(): void
    {
        $withPhotos = $this->listing();
        $this->addPhotos($withPhotos, 2);
        $this->listing(); // no photos

        $this->actingAs($this->superAdmin(), 'admin')
            ->get(route('admin.listings.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Listings/Index', false)
                ->has('listings.data', 2)
                ->where('listings.data.0.photos', [])
                ->where('listings.data.0.cover_thumb_url', null)
                ->has('listings.data.1.photos', 2)
                ->has('listings.data.1.cover_thumb_url'));
    }

    public function test_the_index_query_count_does_not_grow_with_the_number_of_photos(): void
    {
        $admin = $this->superAdmin();

        foreach (range(1, 2) as $ignored) {
            $this->addPhotos($this->listing(), 2);
        }

        // Warm-up request: the first call also loads and caches the admin's permissions.
        $this->actingAs($admin, 'admin')->get(route('admin.listings.index'))->assertOk();

        $small = $this->countQueries(fn () => $this->actingAs($admin, 'admin')->get(route('admin.listings.index'))->assertOk());

        foreach (range(1, 4) as $ignored) {
            $this->addPhotos($this->listing(), 3);
        }

        $large = $this->countQueries(fn () => $this->actingAs($admin, 'admin')->get(route('admin.listings.index'))->assertOk());

        $this->assertSame($small, $large);
    }

    // ---------------------------------------------------------------- helpers

    private function image(int $width = 400, int $height = 400): UploadedFile
    {
        return UploadedFile::fake()->image('photo-'.(++$this->sequence).'.jpg', $width, $height);
    }

    /**
     * Adds photos through the Action, named photo-1, photo-2 ... so order is easy to read.
     */
    private function addPhotos(EquipmentListing $listing, int $count): void
    {
        $files = [];

        for ($index = 1; $index <= $count; $index++) {
            $files[] = UploadedFile::fake()->image('photo-'.$index.'.jpg', 400, 400);
        }

        $this->app->make(AddListingPhotosAction::class)->execute($listing, new AddListingPhotosData($files));
    }

    /**
     * @return list<string>
     */
    private function photoUuids(EquipmentListing $listing): array
    {
        return array_values($listing->media()->where('collection_name', EquipmentListing::PHOTOS)
            ->orderBy('order_column')->orderBy('id')->pluck('uuid')->map(fn ($uuid): string => (string) $uuid)->all());
    }

    /**
     * @return list<string>
     */
    private function photoNames(EquipmentListing $listing): array
    {
        return array_values($listing->media()->where('collection_name', EquipmentListing::PHOTOS)
            ->orderBy('order_column')->orderBy('id')->pluck('name')->map(fn ($name): string => (string) $name)->all());
    }

    private function photoCount(EquipmentListing $listing): int
    {
        return $listing->media()->where('collection_name', EquipmentListing::PHOTOS)->count();
    }

    /**
     * A real JPEG with a fake EXIF segment (APP1) holding a marker string, standing in for GPS data.
     */
    private function jpegWithSecret(string $secret): string
    {
        $image = imagecreatetruecolor(400, 400);
        ob_start();
        imagejpeg($image);
        $jpeg = (string) ob_get_clean();

        $payload = "Exif\0\0".$secret;
        $segment = "\xFF\xE1".pack('n', strlen($payload) + 2).$payload;

        return substr($jpeg, 0, 2).$segment.substr($jpeg, 2);
    }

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
            'icon' => 'compass',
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

    private function listing(): EquipmentListing
    {
        $this->sequence++;

        return $this->app->make(ListingRepositoryInterface::class)->create([
            'slug' => 'listing-'.$this->sequence,
            'account_id' => $this->account()->id,
            'direction' => ListingDirection::Offer,
            'deal_type' => DealType::Sale,
            'category_id' => $this->category()->id,
            'title' => 'Leica Total Station '.$this->sequence,
            'governorate_id' => $this->governorate()->id,
            'whatsapp_number' => '+201001234567',
            'status' => ListingStatus::Active,
            'published_at' => now(),
            'content_updated_at' => now(),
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
