<?php

declare(strict_types=1);

namespace Modules\Accounts\Business\Services;

use Illuminate\Pagination\LengthAwarePaginator;
use Modules\Accounts\Business\DTOs\AccountFiltersData;
use Modules\Accounts\Data\Models\Account;
use Modules\Accounts\DataAccess\Contracts\AccountRepositoryInterface;

// WHY: Read logic lives in a Service, so the controller does not shape the rows.
final class AccountQueryService
{
    public function __construct(
        private readonly AccountRepositoryInterface $accounts,
    ) {}

    /**
     * Paginated rows in the shape the admin table expects: `{ data, links, meta }`.
     *
     * @return array<string, mixed>
     */
    public function paginateForAdmin(AccountFiltersData $filters, int $perPage = 15): array
    {
        $page = $this->accounts->paginateForAdmin($filters, $perPage);

        return $this->page($page);
    }

    /**
     * One account for the detail page, or null when the public id is unknown or the account is deleted.
     *
     * @return array<string, mixed>|null
     */
    public function findForAdmin(string $publicId): ?array
    {
        $account = $this->accounts->findByPublicId($publicId);

        if ($account === null) {
            return null;
        }

        $account->load([
            'individualProfile.governorate',
            'organizationProfile.governorate',
            'organizationProfile.organizationType',
            'verifiedBy',
        ]);
        $account->loadCount('listings');

        return $this->detail($account);
    }

    /**
     * @param  LengthAwarePaginator<int, Account>  $page
     * @return array<string, mixed>
     */
    private function page(LengthAwarePaginator $page): array
    {
        $data = [];

        foreach ($page->items() as $account) {
            $data[] = $this->summary($account);
        }

        return [
            'data' => $data,
            'links' => [
                'first' => $page->url(1),
                'last' => $page->url($page->lastPage()),
                'prev' => $page->previousPageUrl(),
                'next' => $page->nextPageUrl(),
            ],
            'meta' => [
                'current_page' => $page->currentPage(),
                'from' => $page->firstItem(),
                'to' => $page->lastItem(),
                'last_page' => $page->lastPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
                'links' => $page->linkCollection()->map(fn (array $link): array => [
                    'url' => $link['url'],
                    'label' => $link['label'],
                    'active' => $link['active'],
                ])->all(),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function summary(Account $account): array
    {
        return [
            'public_id' => $account->public_id,
            'display_name' => $account->displayName(),
            'email' => $account->email,
            'account_type' => $account->account_type->value,
            'governorate_name' => $this->governorateName($account),
            'is_active' => $account->is_active,
            'verified_at' => $account->verified_at?->toIso8601String(),
            'email_verified_at' => $account->email_verified_at?->toIso8601String(),
            'listings_count' => (int) $account->listings_count,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function detail(Account $account): array
    {
        $individual = $account->individualProfile;
        $organization = $account->organizationProfile;

        return [
            ...$this->summary($account),
            'professional_title' => $individual?->professional_title,
            'organization_type_name' => $organization?->organizationType?->name_ar,
            'about' => $individual->about ?? $organization?->about,
            'whatsapp_number' => $individual->whatsapp_number ?? $organization?->whatsapp_number,
            'address_text' => $organization?->address_text,
            'website_url' => $organization?->website_url,
            'last_login_at' => $account->last_login_at?->toIso8601String(),
            'created_at' => $account->created_at?->toIso8601String(),
            'verified_by_name' => $account->verifiedBy?->name,
        ];
    }

    private function governorateName(Account $account): ?string
    {
        return $account->individualProfile->governorate->name_ar
            ?? $account->organizationProfile?->governorate?->name_ar;
    }
}
