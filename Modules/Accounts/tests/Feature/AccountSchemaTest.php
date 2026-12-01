<?php

declare(strict_types=1);

namespace Modules\Accounts\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Modules\Accounts\Data\database\seeders\OrganizationTypeSeeder;
use Modules\Accounts\Data\Enums\AccountType;
use Modules\Accounts\DataAccess\Contracts\AccountRepositoryInterface;
use Modules\Accounts\DataAccess\Contracts\OrganizationTypeRepositoryInterface;
use Modules\Admins\DataAccess\Contracts\AdminRepositoryInterface;
use Tests\TestCase;

final class AccountSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_account_tables_match_the_erd(): void
    {
        $this->assertTrue(Schema::hasColumns('organization_types', [
            'id', 'name_ar', 'name_en', 'slug', 'is_active',
        ]));
        $this->assertFalse(Schema::hasColumn('organization_types', 'created_at'));

        $this->assertTrue(Schema::hasColumns('accounts', [
            'id', 'public_id', 'account_type', 'email', 'email_verified_at', 'password',
            'is_active', 'verified_at', 'verified_by_admin_id', 'last_login_at',
            'created_at', 'updated_at', 'deleted_at',
        ]));

        $this->assertTrue(Schema::hasColumns('individual_profiles', [
            'id', 'account_id', 'full_name', 'professional_title', 'about',
            'governorate_id', 'whatsapp_number', 'created_at', 'updated_at',
        ]));

        $this->assertTrue(Schema::hasColumns('organization_profiles', [
            'id', 'account_id', 'organization_type_id', 'name', 'slug', 'about',
            'governorate_id', 'address_text', 'website_url', 'whatsapp_number',
            'created_at', 'updated_at',
        ]));
    }

    public function test_creating_an_account_fills_a_public_id_and_soft_delete_hides_it(): void
    {
        $accounts = $this->app->make(AccountRepositoryInterface::class);

        $account = $accounts->create([
            'account_type' => AccountType::Individual,
            'email' => 'engineer@massah.test',
            'password' => 'secret-secret',
            'is_active' => true,
        ]);

        $this->assertSame(26, strlen($account->public_id));
        $this->assertNotSame((string) $account->id, $account->public_id);

        $accounts->delete($account);

        $this->assertSoftDeleted('accounts', ['id' => $account->id]);
        $this->assertNull($accounts->findById($account->id));
        $this->assertNull($accounts->findByPublicId($account->public_id));
    }

    public function test_organization_type_seeder_loads_the_three_reference_types(): void
    {
        $this->seed(OrganizationTypeSeeder::class);

        $types = $this->app->make(OrganizationTypeRepositoryInterface::class);

        $this->assertDatabaseCount('organization_types', count(OrganizationTypeSeeder::definitions()));
        $this->assertSame('مكتب هندسي', $types->findBySlug('engineering-office')?->name_ar);
        $this->assertCount(3, $types->listActive());
    }

    public function test_deleting_the_verifying_admin_keeps_the_account(): void
    {
        $admins = $this->app->make(AdminRepositoryInterface::class);
        $accounts = $this->app->make(AccountRepositoryInterface::class);

        $admin = $admins->create([
            'name' => 'Reviewer',
            'email' => 'reviewer@massah.test',
            'password' => 'secret-secret',
            'is_active' => true,
        ]);

        $account = $accounts->create([
            'account_type' => AccountType::Organization,
            'email' => 'office@massah.test',
            'password' => 'secret-secret',
            'is_active' => true,
            'verified_at' => now(),
            'verified_by_admin_id' => $admin->id,
        ]);

        $admins->delete($admin);

        $fresh = $accounts->findById($account->id);

        $this->assertNotNull($fresh);
        $this->assertNull($fresh->verified_by_admin_id);
    }
}
