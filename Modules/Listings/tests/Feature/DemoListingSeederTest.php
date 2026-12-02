<?php

declare(strict_types=1);

namespace Modules\Listings\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Modules\Accounts\Data\database\seeders\DemoAccountSeeder;
use Modules\Accounts\Data\database\seeders\OrganizationTypeSeeder;
use Modules\Accounts\Data\Models\Account;
use Modules\Catalog\Data\database\seeders\BrandSeeder;
use Modules\Catalog\Data\database\seeders\CategorySeeder;
use Modules\Catalog\Data\database\seeders\GovernorateSeeder;
use Modules\Catalog\Data\Models\EquipmentCategory;
use Modules\Listings\Data\database\seeders\DemoImageLibrary;
use Modules\Listings\Data\database\seeders\DemoImageManifest;
use Modules\Listings\Data\database\seeders\DemoListings;
use Modules\Listings\Data\database\seeders\DemoListingSeeder;
use Modules\Listings\Data\Enums\ListingStatus;
use Modules\Listings\Data\Models\EquipmentListing;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Tests\TestCase;

final class DemoListingSeederTest extends TestCase
{
    use RefreshDatabase;

    private string $imageDirectory;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $this->imageDirectory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'massah-demo-images-'.uniqid();
        mkdir($this->imageDirectory);

        $this->seed([
            GovernorateSeeder::class,
            BrandSeeder::class,
            CategorySeeder::class,
            OrganizationTypeSeeder::class,
            DemoAccountSeeder::class,
        ]);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->imageDirectory.DIRECTORY_SEPARATOR.'*') ?: [] as $file) {
            unlink($file);
        }

        rmdir($this->imageDirectory);

        parent::tearDown();
    }

    public function test_the_manifest_covers_every_photo_the_listings_use(): void
    {
        $used = collect(DemoListings::definitions())->pluck('photos')->flatten()->unique();

        foreach ($used as $key) {
            $this->assertArrayHasKey($key, DemoImageManifest::FILES, "Photo key {$key} is not in the manifest.");
        }
    }

    public function test_it_creates_fifteen_listings_with_photos_and_realistic_states(): void
    {
        $this->seedListings(withPhotos: true);

        $listings = EquipmentListing::query()->get();

        $this->assertCount(15, $listings);
        $this->assertSame(1, $listings->where('status', ListingStatus::Closed)->count());

        $hidden = $listings->where('status', ListingStatus::Hidden);
        $this->assertCount(1, $hidden);
        $this->assertNotNull($hidden->first()->moderation_note);

        // WHY: Going through CreateListingAction means every row has a ULID and a slug.
        $this->assertTrue($listings->every(fn (EquipmentListing $l): bool => strlen($l->public_id) === 26 && $l->slug !== ''));

        $withPhotos = $listings->first(fn (EquipmentListing $l): bool => str_contains($l->title, 'Viva TS16'));
        $this->assertCount(3, $withPhotos->getMedia('photos'));
        $this->assertTrue($withPhotos->getFirstMedia('photos')->hasGeneratedConversion('thumb'));

        // The request listing has no photos by design, and dates are spread over time.
        $this->assertSame(0, $listings->first(fn (EquipmentListing $l): bool => $l->direction->value === 'request')->getMedia('photos')->count());
        $this->assertGreaterThan(30, $listings->min('created_at')->diffInDays($listings->max('created_at')));
    }

    public function test_running_it_twice_does_not_duplicate_anything(): void
    {
        $this->seedListings(withPhotos: false);
        $this->seedListings(withPhotos: false);

        $this->assertSame(15, EquipmentListing::query()->count());
        $this->assertSame(5, Account::query()->count());

        $this->seed(DemoAccountSeeder::class);
        $this->assertSame(5, Account::query()->count());
    }

    public function test_it_still_seeds_when_no_photos_were_downloaded(): void
    {
        $this->seedListings(withPhotos: false);

        $this->assertSame(15, EquipmentListing::query()->count());
        $this->assertSame(0, Media::query()->count());
    }

    public function test_the_category_seeder_keeps_admin_edits(): void
    {
        EquipmentCategory::query()->where('slug', 'levels')->update(['name_ar' => 'اسم معدّل', 'is_active' => false]);

        $this->seed(CategorySeeder::class);

        $levels = EquipmentCategory::query()->where('slug', 'levels')->firstOrFail();
        $this->assertSame('اسم معدّل', $levels->name_ar);
        $this->assertFalse($levels->is_active);
        $digitalLevels = EquipmentCategory::query()->where('slug', 'digital-levels')->firstOrFail();
        $this->assertSame('levels', $digitalLevels->parent?->slug);
    }

    private function seedListings(bool $withPhotos): void
    {
        if ($withPhotos) {
            foreach (collect(DemoListings::definitions())->pluck('photos')->flatten()->unique() as $key) {
                $this->makeJpeg($this->imageDirectory.DIRECTORY_SEPARATOR.$key.'.jpg');
            }
        }

        (new DemoListingSeeder(new DemoImageLibrary($this->imageDirectory)))
            ->setContainer($this->app)
            ->run();
    }

    private function makeJpeg(string $path): void
    {
        $image = imagecreatetruecolor(640, 480);
        imagefill($image, 0, 0, (int) imagecolorallocate($image, 120, 140, 160));
        imagejpeg($image, $path);
        imagedestroy($image);
    }
}
