<?php

declare(strict_types=1);

namespace Modules\Accounts\Business\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Accounts\Business\DTOs\RegisterAccountData;
use Modules\Accounts\Data\Enums\AccountType;
use Modules\Accounts\Data\Models\Account;
use Modules\Accounts\DataAccess\Contracts\AccountRepositoryInterface;
use Modules\Accounts\DataAccess\Contracts\IndividualProfileRepositoryInterface;
use Modules\Accounts\DataAccess\Contracts\OrganizationProfileRepositoryInterface;

final class RegisterAccountAction
{
    public function __construct(
        private readonly AccountRepositoryInterface $accounts,
        private readonly IndividualProfileRepositoryInterface $individuals,
        private readonly OrganizationProfileRepositoryInterface $organizations,
    ) {}

    /**
     * WHY: The account row and its profile are one use case. The transaction
     * rolls both back if the profile write fails.
     */
    public function execute(RegisterAccountData $data): Account
    {
        return DB::transaction(function () use ($data): Account {
            $account = $this->accounts->create([
                'account_type' => $data->accountType,
                'email' => $data->email,
                'password' => $data->password,
                'is_active' => true,
            ]);

            if ($data->accountType === AccountType::Individual) {
                $this->individuals->create([
                    'account_id' => $account->id,
                    'full_name' => (string) $data->fullName,
                    'professional_title' => $data->professionalTitle,
                    'governorate_id' => $data->governorateId,
                    'whatsapp_number' => $data->whatsappNumber,
                ]);

                return $account;
            }

            $this->organizations->create([
                'account_id' => $account->id,
                'organization_type_id' => $data->organizationTypeId,
                'name' => (string) $data->organizationName,
                'slug' => $this->uniqueSlug((string) $data->organizationName),
                'about' => $data->about,
                'governorate_id' => $data->governorateId,
                'address_text' => $data->addressText,
                'website_url' => $data->websiteUrl,
                'whatsapp_number' => $data->whatsappNumber,
            ]);

            return $account;
        });
    }

    /**
     * WHY: Arabic names often slug to an empty string. A suffix keeps the
     * column unique without exposing the internal account id.
     */
    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name);

        if ($base === '') {
            $base = 'org-'.Str::lower((string) Str::ulid());
        }

        $slug = $base;
        $suffix = 2;

        while ($this->organizations->existsBySlug($slug)) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }
}
