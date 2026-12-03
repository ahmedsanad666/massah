<?php

declare(strict_types=1);

namespace Modules\Accounts\Business\Actions;

use Illuminate\Support\Str;
use Modules\Accounts\Business\DTOs\CreateOrganizationTypeData;
use Modules\Accounts\Data\Models\OrganizationType;
use Modules\Accounts\DataAccess\Contracts\OrganizationTypeRepositoryInterface;

final class CreateOrganizationTypeAction
{
    public function __construct(
        private readonly OrganizationTypeRepositoryInterface $types,
    ) {}

    public function execute(CreateOrganizationTypeData $data): OrganizationType
    {
        return $this->types->create([
            'name_ar' => $data->nameAr,
            'name_en' => $data->nameEn,
            'slug' => $this->uniqueSlug($data->nameEn),
            'is_active' => $data->isActive,
        ]);
    }

    private function uniqueSlug(string $nameEn): string
    {
        $base = Str::slug($nameEn);

        // WHY: A name with no latin letters or digits can slug to an empty string.
        if ($base === '') {
            $base = 'type-'.Str::lower((string) Str::ulid());
        }

        $slug = $base;
        $suffix = 2;

        while ($this->types->findBySlug($slug) !== null) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }
}
