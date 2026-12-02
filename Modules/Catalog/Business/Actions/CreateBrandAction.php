<?php

declare(strict_types=1);

namespace Modules\Catalog\Business\Actions;

use Illuminate\Support\Str;
use Modules\Catalog\Business\DTOs\CreateBrandData;
use Modules\Catalog\Data\Models\EquipmentBrand;
use Modules\Catalog\DataAccess\Contracts\BrandRepositoryInterface;

final class CreateBrandAction
{
    public function __construct(
        private readonly BrandRepositoryInterface $brands,
    ) {}

    public function execute(CreateBrandData $data): EquipmentBrand
    {
        return $this->brands->create([
            'name' => $data->name,
            'slug' => $this->uniqueSlug($data->name),
            'is_active' => $data->isActive,
        ]);
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name);

        // WHY: A name with no latin letters or digits can slug to an empty string.
        if ($base === '') {
            $base = 'brand-'.Str::lower((string) Str::ulid());
        }

        $slug = $base;
        $suffix = 2;

        while ($this->brands->findBySlug($slug) !== null) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }
}
