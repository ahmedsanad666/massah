<?php

declare(strict_types=1);

namespace Modules\Admins\Data\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property int $id
 * @property string $public_id
 * @property string $name
 * @property string $email
 * @property string $password
 * @property bool $is_active
 * @property Carbon|null $last_login_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, Role> $roles
 */
#[Fillable(['public_id', 'name', 'email', 'password', 'is_active', 'last_login_at'])]
#[Hidden(['password'])]
class Admin extends Authenticatable
{
    use HasRoles;

    public const SUPER_ADMIN_ROLE = 'Super Admin';

    protected $table = 'admins';

    /**
     * WHY: Spatie reads this so roles and permissions stay on the admin guard,
     * separate from the public account guard.
     */
    protected string $guard_name = 'admin';

    protected static function booted(): void
    {
        static::creating(function (Admin $admin): void {
            // WHY: HasUlids would replace the primary key. The internal id stays hidden.
            $publicId = $admin->getAttributes()['public_id'] ?? null;

            if (! is_string($publicId) || $publicId === '') {
                $admin->public_id = (string) Str::ulid();
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    /**
     * @param  Builder<Admin>  $query
     * @return Builder<Admin>
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('name');
    }
}
