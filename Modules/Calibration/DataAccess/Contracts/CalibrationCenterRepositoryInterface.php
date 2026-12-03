<?php

declare(strict_types=1);

namespace Modules\Calibration\DataAccess\Contracts;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Modules\Calibration\Data\Models\CalibrationCenter;
use Modules\Core\Contracts\RepositoryInterface;

/**
 * @extends RepositoryInterface<CalibrationCenter>
 */
interface CalibrationCenterRepositoryInterface extends RepositoryInterface
{
    public function findByPublicId(string $publicId): ?CalibrationCenter;

    public function slugExists(string $slug): bool;

    /**
     * Every center with its governorate and logo eager-loaded, for the admin table.
     *
     * @return Collection<int, CalibrationCenter>
     */
    public function listForAdmin(): Collection;

    /**
     * Store the logo, replacing the previous one (the collection keeps a single file).
     */
    public function replaceLogo(CalibrationCenter $center, UploadedFile $file): void;

    public function removeLogo(CalibrationCenter $center): void;
}
