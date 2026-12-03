<?php

declare(strict_types=1);

namespace Modules\Accounts\Data\Models;

use Illuminate\Auth\MustVerifyEmail;
use Illuminate\Contracts\Auth\MustVerifyEmail as MustVerifyEmailContract;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Modules\Accounts\Business\Notifications\VerifyAccountEmail;
use Modules\Accounts\Data\Enums\AccountType;
use Modules\Admins\Data\Models\Admin;
use Modules\Listings\Data\Models\EquipmentListing;

/**
 * @property int $id
 * @property string $public_id
 * @property AccountType $account_type
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property bool $is_active
 * @property Carbon|null $verified_at
 * @property int|null $verified_by_admin_id
 * @property Carbon|null $last_login_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read IndividualProfile|null $individualProfile
 * @property-read OrganizationProfile|null $organizationProfile
 * @property-read Admin|null $verifiedBy
 * @property-read int $listings_count
 */
#[Fillable([
    'public_id',
    'account_type',
    'email',
    'email_verified_at',
    'password',
    'is_active',
    'verified_at',
    'verified_by_admin_id',
    'last_login_at',
])]
#[Hidden(['password'])]
class Account extends Authenticatable implements MustVerifyEmailContract
{
    use MustVerifyEmail;
    use Notifiable;
    use SoftDeletes;

    /**
     * WHY: The framework notification puts the internal id in the URL.
     * This one signs public_id instead.
     */
    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new VerifyAccountEmail);
    }

    protected $table = 'accounts';

    protected static function booted(): void
    {
        static::creating(function (Account $account): void {
            // WHY: HasUlids would replace the primary key. The ERD keeps id internal.
            $publicId = $account->getAttributes()['public_id'] ?? null;

            if (! is_string($publicId) || $publicId === '') {
                $account->public_id = (string) Str::ulid();
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'account_type' => AccountType::class,
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'verified_at' => 'datetime',
            'last_login_at' => 'datetime',
        ];
    }

    /**
     * @return HasOne<IndividualProfile, $this>
     */
    public function individualProfile(): HasOne
    {
        return $this->hasOne(IndividualProfile::class);
    }

    /**
     * @return HasOne<OrganizationProfile, $this>
     */
    public function organizationProfile(): HasOne
    {
        return $this->hasOne(OrganizationProfile::class);
    }

    /**
     * Name shown in admin lists: the person's or organization's name, else the email.
     * WHY: One place for the fallback rule. Eager-load both profiles to avoid extra queries.
     */
    public function displayName(): string
    {
        // WHY: `??` already short-circuits on a null relation, so plain `->` is safe here.
        return $this->individualProfile->full_name
            ?? $this->organizationProfile->name
            ?? $this->email;
    }

    /**
     * Read-only link to the admin who granted the verified badge.
     *
     * @return BelongsTo<Admin, $this>
     */
    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'verified_by_admin_id');
    }

    /**
     * WHY: A read across modules, so the admin list can count this account's listings
     * without the Accounts module writing to the listings table.
     *
     * @return HasMany<EquipmentListing, $this>
     */
    public function listings(): HasMany
    {
        return $this->hasMany(EquipmentListing::class, 'account_id');
    }
}
