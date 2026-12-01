<?php

declare(strict_types=1);

namespace Modules\Admins\DataAccess\Contracts;

use Illuminate\Database\Eloquent\Collection;
use Modules\Admins\Data\Models\Admin;
use Modules\Core\Contracts\RepositoryInterface;

/**
 * @extends RepositoryInterface<Admin>
 */
interface AdminRepositoryInterface extends RepositoryInterface
{
    public function findByEmail(string $email): ?Admin;

    /**
     * @return Collection<int, Admin>
     */
    public function listOrdered(): Collection;
}
