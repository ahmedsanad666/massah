<?php

declare(strict_types=1);

namespace Modules\Accounts\DataAccess\Contracts;

use Illuminate\Database\Eloquent\Collection;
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
     * Profiles are eager-loaded so callers can show a display name without extra queries.
     *
     * @return Collection<int, Account>
     */
    public function searchActive(string $term, int $limit = 20): Collection;
}
