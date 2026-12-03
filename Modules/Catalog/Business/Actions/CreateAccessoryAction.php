<?php

declare(strict_types=1);

namespace Modules\Catalog\Business\Actions;

use Illuminate\Support\Str;
use Modules\Catalog\Business\DTOs\CreateAccessoryData;
use Modules\Catalog\Data\Models\Accessory;
use Modules\Catalog\DataAccess\Contracts\AccessoryRepositoryInterface;

final class CreateAccessoryAction
{
    public function __construct(
        private readonly AccessoryRepositoryInterface $accessories,
    ) {}

    public function execute(CreateAccessoryData $data): Accessory
    {
        return $this->accessories->create([
            'name_ar' => $data->nameAr,
            'name_en' => $data->nameEn,
            // WHY: The slug comes from the English name, because Arabic text slugs to an empty string.
            'slug' => $this->uniqueSlug($data->nameEn),
            'sort_order' => $data->sortOrder,
            'is_active' => $data->isActive,
        ]);
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::limit(Str::slug($name), 150, '');

        if ($base === '') {
            $base = 'accessory-'.Str::lower((string) Str::ulid());
        }

        $slug = $base;
        $suffix = 2;

        while ($this->accessories->findBySlug($slug) !== null) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }
}
