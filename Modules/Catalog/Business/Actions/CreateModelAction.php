<?php

declare(strict_types=1);

namespace Modules\Catalog\Business\Actions;

use Illuminate\Support\Str;
use Modules\Catalog\Business\DTOs\CreateModelData;
use Modules\Catalog\Business\Exceptions\ModelRuleException;
use Modules\Catalog\Data\Models\EquipmentModel;
use Modules\Catalog\DataAccess\Contracts\BrandRepositoryInterface;
use Modules\Catalog\DataAccess\Contracts\ModelRepositoryInterface;

final class CreateModelAction
{
    public function __construct(
        private readonly ModelRepositoryInterface $models,
        private readonly BrandRepositoryInterface $brands,
    ) {}

    public function execute(CreateModelData $data): EquipmentModel
    {
        $brand = $this->brands->findById($data->brandId);

        if ($brand === null) {
            throw new ModelRuleException('brand_id', 'الماركة غير موجودة.');
        }

        return $this->models->create([
            'brand_id' => $data->brandId,
            'category_id' => $data->categoryId,
            'name' => $data->name,
            // WHY: The brand is part of the slug, so "TS07" under two brands does not collide.
            'slug' => $this->uniqueSlug($brand->name.' '.$data->name),
            'is_active' => $data->isActive,
        ]);
    }

    private function uniqueSlug(string $source): string
    {
        $base = Str::limit(Str::slug($source), 150, '');

        // WHY: A name with no latin letters or digits can slug to an empty string.
        if ($base === '') {
            $base = 'model-'.Str::lower((string) Str::ulid());
        }

        $slug = $base;
        $suffix = 2;

        while ($this->models->findBySlug($slug) !== null) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }
}
