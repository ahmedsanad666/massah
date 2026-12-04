<?php

declare(strict_types=1);

namespace Modules\Accounts\DataAccess\Contracts;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Modules\Accounts\Business\DTOs\AccountFiltersData;
use Modules\Accounts\Data\Models\Account;
use Modules\Core\Contracts\RepositoryInterface;

/**
 * @extends RepositoryInterface<Account>
 */
interface AccountRepositoryInterface extends RepositoryInterface
{
    public function findByPublicId(string $publicId): ?Account;

    public function findByEmail(string $email): ?Account;

    /**
     * Active, non-deleted accounts matching an email, a person's name or an organization's name.
     * Newest first. An empty term matches every account, so it returns the newest ones.
     * Profiles are eager-loaded so callers can show a display name without extra queries.
     *
     * @return Collection<int, Account>
     */
    public function searchActive(string $term, int $limit = 20): Collection;

    /**
     * Newest accounts first. Soft-deleted accounts stay hidden.
     *
     * @return LengthAwarePaginator<int, Account>
     */
    public function paginateForAdmin(AccountFiltersData $filters, int $perPage = 15): LengthAwarePaginator;

    /**
     * Active, verified organizations, newest verification first.
     *
     * @return Collection<int, Account>
     */
    public function getVerifiedOrganizations(int $limit = 8): Collection;

    public function countVerifiedOrganizations(): int;
}
