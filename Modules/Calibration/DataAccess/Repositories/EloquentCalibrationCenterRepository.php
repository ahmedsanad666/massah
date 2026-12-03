<?php

declare(strict_types=1);

namespace Modules\Calibration\DataAccess\Repositories;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Modules\Calibration\Data\Models\CalibrationCenter;
use Modules\Calibration\DataAccess\Contracts\CalibrationCenterRepositoryInterface;

final class EloquentCalibrationCenterRepository implements CalibrationCenterRepositoryInterface
{
    public function findById(int $id): ?CalibrationCenter
    {
        return CalibrationCenter::query()->whereKey($id)->first();
    }

    public function findByPublicId(string $publicId): ?CalibrationCenter
    {
        return CalibrationCenter::query()->where('public_id', $publicId)->first();
    }

    public function slugExists(string $slug): bool
    {
        return CalibrationCenter::query()->where('slug', $slug)->exists();
    }

    public function listForAdmin(): Collection
    {
        // WHY: Eager-load what the table shows, so the number of queries stays fixed however many rows exist.
        return CalibrationCenter::query()
            ->with(['governorate', 'media'])
            ->ordered()
            ->get();
    }

    public function create(array $attributes): CalibrationCenter
    {
        return CalibrationCenter::query()->create($attributes);
    }

    public function update(Model $model, array $attributes): CalibrationCenter
    {
        $model->fill($attributes)->save();

        return $model;
    }

    public function delete(Model $model): bool
    {
        return (bool) $model->delete();
    }

    public function replaceLogo(CalibrationCenter $center, UploadedFile $file): void
    {
        // WHY: A generated name avoids collisions and never trusts the client's file name.
        // extension() is guessed from the file content, not from the client's name.
        $center->addMedia($file)
            ->usingFileName(Str::lower((string) Str::ulid()).'.'.($file->extension() ?: 'jpg'))
            ->toMediaCollection(CalibrationCenter::LOGO);

        // WHY: Drop any cached media relation so the next read sees the new logo.
        $center->unsetRelation('media');
    }

    public function removeLogo(CalibrationCenter $center): void
    {
        $center->clearMediaCollection(CalibrationCenter::LOGO);
        $center->unsetRelation('media');
    }
}
