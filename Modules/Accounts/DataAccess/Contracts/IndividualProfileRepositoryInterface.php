<?php

declare(strict_types=1);

namespace Modules\Accounts\DataAccess\Contracts;

use Modules\Accounts\Data\Models\IndividualProfile;
use Modules\Core\Contracts\RepositoryInterface;

/**
 * @extends RepositoryInterface<IndividualProfile>
 */
interface IndividualProfileRepositoryInterface extends RepositoryInterface {}
