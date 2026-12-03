<?php

declare(strict_types=1);

namespace Modules\Listings\Data\database\seeders;

use Illuminate\Database\Seeder;
use Modules\Accounts\Data\Models\Account;
use Modules\Admins\Data\database\seeders\LocalAdminSeeder;
use Modules\Admins\DataAccess\Contracts\AdminRepositoryInterface;
use Modules\Catalog\Data\Models\EquipmentBrand;
use Modules\Catalog\Data\Models\EquipmentCategory;
use Modules\Catalog\Data\Models\Governorate;
use Modules\Listings\Business\Actions\CreateListingAction;
use Modules\Listings\Business\Actions\ModerateListingAction;
use Modules\Listings\Business\DTOs\CreateListingData;
use Modules\Listings\Business\DTOs\ModerateListingData;
use Modules\Listings\Data\Enums\ListingStatus;
use Modules\Listings\Data\Models\EquipmentListing;

// MODULE: Listings | LAYER: Data (seeders)
// WHY: Demo listings go through CreateListingAction, so the slug, ULID, published_at, photo
// normalising and thumb/medium conversions are exactly what a real admin submit produces.
class DemoListingSeeder extends Seeder
{
    public function __construct(private readonly ?DemoImageLibrary $images = null) {}

    public function run(): void
    {
        $library = $this->images ?? new DemoImageLibrary;

        if ($library->isEmpty()) {
            $this->command?->warn('No demo photos found. Run `php artisan massah:fetch-demo-images` first; seeding listings without photos.');
        }

        $create = app(CreateListingAction::class);
        $definitions = DemoListings::definitions();

        foreach ($definitions as $index => $definition) {
            $owner = Account::query()
                ->with(['individualProfile', 'organizationProfile'])
                ->where('email', $definition['owner'])
                ->first();

            if ($owner === null) {
                $this->command?->warn("Owner {$definition['owner']} not found; skipping \"{$definition['title']}\". Seed the demo accounts first.");

                continue;
            }

            // WHY: Skipping an existing title makes the seeder safe to run again.
            $exists = EquipmentListing::withTrashed()
                ->where('account_id', $owner->id)
                ->where('title', $definition['title'])
                ->exists();

            if ($exists) {
                continue;
            }

            $categoryId = EquipmentCategory::query()->where('slug', $definition['category'])->value('id');
            $governorateId = Governorate::query()->where('slug', $definition['governorate'])->value('id');

            if ($categoryId === null || $governorateId === null) {
                $this->command?->warn("Category or governorate missing for \"{$definition['title']}\"; skipping.");

                continue;
            }

            $listing = $create->execute(new CreateListingData(
                accountPublicId: $owner->public_id,
                direction: $definition['direction'],
                dealType: $definition['deal'],
                categoryId: (int) $categoryId,
                brandId: $definition['brand'] === null
                    ? null
                    : EquipmentBrand::query()->where('slug', $definition['brand'])->value('id'),
                // WHY: Demo models are free text ("other"), so the demo data does not depend on the model catalog.
                modelId: null,
                modelOther: $definition['model'],
                serialNumber: null,
                title: $definition['title'],
                description: $definition['description'],
                seoDescription: mb_substr(str_replace("\n", ' ', $definition['description']), 0, 160),
                condition: $definition['condition'],
                manufactureYear: $definition['year'],
                hasCalibrationCertificate: false,
                hasWarranty: false,
                governorateId: (int) $governorateId,
                whatsappNumber: $owner->individualProfile->whatsapp_number
                    ?? $owner->organizationProfile->whatsapp_number
                    ?? '+201000000000',
                // WHY: Closed and hidden listings are first published, then moderated, like in real life.
                status: ListingStatus::Active,
                photos: $library->files($definition['photos']),
            ));

            $this->moderate($listing, $definition['status'], $definition['note']);
            $this->spreadDates($listing, $index, count($definitions));
        }
    }

    private function moderate(EquipmentListing $listing, ListingStatus $status, ?string $note): void
    {
        if ($status === ListingStatus::Active) {
            return;
        }

        $admin = app(AdminRepositoryInterface::class)->findByEmail(LocalAdminSeeder::EMAIL);

        if ($admin === null) {
            // Without an admin there is no one to credit, so set the state directly.
            $listing->forceFill(['status' => $status, 'moderation_note' => $note])->saveQuietly();

            return;
        }

        app(ModerateListingAction::class)->execute($listing, new ModerateListingData(
            status: $status,
            note: $note,
            adminId: (int) $admin->getKey(),
        ));
    }

    /**
     * Spread the listings over the last 60 days, oldest first, so lists and sorting look realistic.
     */
    private function spreadDates(EquipmentListing $listing, int $index, int $total): void
    {
        $daysAgo = (int) round(60 - ($index * 60 / max($total - 1, 1)));
        $createdAt = now()->subDays($daysAgo)->subHours($index * 3 % 24);
        $published = $createdAt->copy()->addHour();

        // WHY: A query-builder update skips Eloquent timestamps, so created_at keeps the spread value.
        EquipmentListing::withTrashed()->whereKey($listing->getKey())->toBase()->update([
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
            'published_at' => $published,
            'content_updated_at' => $createdAt,
        ]);
    }
}
