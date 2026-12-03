<?php

declare(strict_types=1);

namespace Modules\Accounts\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Accounts\Data\Enums\AccountType;
use Modules\Accounts\Data\Models\Account;
use Modules\Accounts\Data\Models\OrganizationType;
use Modules\Accounts\DataAccess\Contracts\AccountRepositoryInterface;
use Modules\Accounts\DataAccess\Contracts\IndividualProfileRepositoryInterface;
use Modules\Accounts\DataAccess\Contracts\OrganizationProfileRepositoryInterface;
use Modules\Admins\Data\database\seeders\PermissionSeeder;
use Modules\Admins\Data\database\seeders\RoleSeeder;
use Modules\Admins\Data\Models\Admin;
use Modules\Admins\DataAccess\Contracts\AdminRepositoryInterface;
use Modules\Catalog\Data\Models\EquipmentCategory;
use Modules\Catalog\Data\Models\Governorate;
use Modules\Core\Enums\Permission;
use Modules\Listings\Data\Models\EquipmentListing;
use Tests\TestCase;

final class AccountAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_admin_login(): void
    {
        $this->get(route('admin.accounts.index'))->assertRedirect(route('admin.login'));
    }

    public function test_there_is_no_store_or_destroy_route(): void
    {
        $this->assertFalse(Route::has('admin.accounts.store'));
        $this->assertFalse(Route::has('admin.accounts.destroy'));
    }

    public function test_admin_without_permission_is_forbidden_everywhere(): void
    {
        $this->seed(PermissionSeeder::class);

        $admin = $this->admin('editor@massah.test');
        $account = $this->person('ahmed@massah.test', 'أحمد');

        $this->actingAs($admin, 'admin')->get(route('admin.accounts.index'))->assertForbidden();
        $this->actingAs($admin, 'admin')->get(route('admin.accounts.show', $account))->assertForbidden();
        $this->actingAs($admin, 'admin')->patch(route('admin.accounts.verify', $account))->assertForbidden();
        $this->actingAs($admin, 'admin')->patch(route('admin.accounts.unverify', $account))->assertForbidden();
        $this->actingAs($admin, 'admin')->patch(route('admin.accounts.active', $account))->assertForbidden();

        $this->assertNull($account->refresh()->verified_at);
        $this->assertTrue($account->is_active);
    }

    public function test_view_permission_can_list_and_open_but_cannot_change_the_account(): void
    {
        $this->seed(PermissionSeeder::class);

        $admin = $this->admin('viewer@massah.test');
        $admin->givePermissionTo(Permission::AccountsView->value);
        $account = $this->person('ahmed@massah.test', 'أحمد');

        $this->actingAs($admin, 'admin')->get(route('admin.accounts.index'))->assertOk();
        $this->actingAs($admin, 'admin')->get(route('admin.accounts.show', $account))->assertOk();
        $this->actingAs($admin, 'admin')->patch(route('admin.accounts.verify', $account))->assertForbidden();
        $this->actingAs($admin, 'admin')->patch(route('admin.accounts.active', $account))->assertForbidden();
    }

    public function test_index_filters_and_hides_secrets_and_deleted_accounts(): void
    {
        $admin = $this->superAdmin();
        $person = $this->person('ahmed@massah.test', 'أحمد المساح');
        $this->office('office@massah.test', 'مكتب النيل');
        $inactive = $this->person('hidden@massah.test', 'حساب موقوف', active: false);
        $verified = $this->person('verified@massah.test', 'حساب موثّق');
        $verified->forceFill(['verified_at' => now(), 'verified_by_admin_id' => $admin->id])->save();
        $deleted = $this->person('gone@massah.test', 'حساب محذوف');
        $deleted->delete();

        $this->actingAs($admin, 'admin')
            ->get(route('admin.accounts.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Accounts/Index')
                ->has('accounts.data', 4)
                ->missing('accounts.data.0.id')
                ->missing('accounts.data.0.password'));

        $this->actingAs($admin, 'admin')
            ->get(route('admin.accounts.index', ['search' => 'أحمد']))
            ->assertInertia(fn (Assert $page) => $page
                ->has('accounts.data', 1)
                ->where('accounts.data.0.public_id', $person->public_id)
                ->where('accounts.data.0.display_name', 'أحمد المساح'));

        $this->actingAs($admin, 'admin')
            ->get(route('admin.accounts.index', ['search' => 'office@']))
            ->assertInertia(fn (Assert $page) => $page
                ->has('accounts.data', 1)
                ->where('accounts.data.0.display_name', 'مكتب النيل')
                ->where('accounts.data.0.account_type', 'organization'));

        $this->actingAs($admin, 'admin')
            ->get(route('admin.accounts.index', ['account_type' => 'organization']))
            ->assertInertia(fn (Assert $page) => $page->has('accounts.data', 1));

        $this->actingAs($admin, 'admin')
            ->get(route('admin.accounts.index', ['verified' => 'yes']))
            ->assertInertia(fn (Assert $page) => $page
                ->has('accounts.data', 1)
                ->where('accounts.data.0.public_id', $verified->public_id));

        $this->actingAs($admin, 'admin')
            ->get(route('admin.accounts.index', ['active' => 'inactive']))
            ->assertInertia(fn (Assert $page) => $page
                ->has('accounts.data', 1)
                ->where('accounts.data.0.public_id', $inactive->public_id));
    }

    public function test_listings_count_counts_live_listings_only(): void
    {
        $admin = $this->superAdmin();
        $account = $this->person('ahmed@massah.test', 'أحمد');
        $this->listingFor($account);
        $deleted = $this->listingFor($account);
        $deleted->delete();

        $this->actingAs($admin, 'admin')
            ->get(route('admin.accounts.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('accounts.data.0.listings_count', 1));

        $this->actingAs($admin, 'admin')
            ->get(route('admin.accounts.show', $account))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Accounts/Show')
                ->where('account.public_id', $account->public_id)
                ->where('account.listings_count', 1)
                ->where('account.email', 'ahmed@massah.test')
                ->missing('account.id')
                ->missing('account.password'));
    }

    public function test_an_unknown_account_is_not_found(): void
    {
        $admin = $this->superAdmin();

        $this->actingAs($admin, 'admin')
            ->get('/admin/accounts/'.Str::ulid())
            ->assertNotFound();
    }

    public function test_verify_sets_the_badge_once_and_unverify_clears_it(): void
    {
        $this->freezeTime();

        $admin = $this->superAdmin();
        $account = $this->person('ahmed@massah.test', 'أحمد');

        $this->actingAs($admin, 'admin')
            ->patch(route('admin.accounts.verify', $account))
            ->assertRedirect();

        $account->refresh();
        $verifiedAt = $account->verified_at;

        $this->assertNotNull($verifiedAt);
        $this->assertSame($admin->id, $account->verified_by_admin_id);

        $this->travel(5)->minutes();

        $this->actingAs($admin, 'admin')
            ->patch(route('admin.accounts.verify', $account))
            ->assertRedirect();

        $this->assertTrue($account->refresh()->verified_at?->equalTo($verifiedAt));

        $this->actingAs($admin, 'admin')
            ->patch(route('admin.accounts.unverify', $account))
            ->assertRedirect();

        $account->refresh();
        $this->assertNull($account->verified_at);
        $this->assertNull($account->verified_by_admin_id);
    }

    public function test_activate_flips_is_active(): void
    {
        $admin = $this->superAdmin();
        $account = $this->person('ahmed@massah.test', 'أحمد');

        $this->actingAs($admin, 'admin')
            ->patch(route('admin.accounts.active', $account))
            ->assertRedirect();
        $this->assertFalse($account->refresh()->is_active);

        $this->actingAs($admin, 'admin')
            ->patch(route('admin.accounts.active', $account))
            ->assertRedirect();
        $this->assertTrue($account->refresh()->is_active);
    }

    private function superAdmin(): Admin
    {
        $this->seed(PermissionSeeder::class);
        $this->seed(RoleSeeder::class);

        $admin = $this->admin('owner@massah.test');
        $admin->assignRole(Admin::SUPER_ADMIN_ROLE);

        return $admin;
    }

    private function admin(string $email): Admin
    {
        return $this->app->make(AdminRepositoryInterface::class)->create([
            'name' => 'Admin',
            'email' => $email,
            'password' => 'secret-secret',
            'is_active' => true,
        ]);
    }

    private function person(string $email, string $name, bool $active = true): Account
    {
        $account = $this->app->make(AccountRepositoryInterface::class)->create([
            'account_type' => AccountType::Individual,
            'email' => $email,
            'password' => 'secret-secret',
            'is_active' => $active,
        ]);

        $this->app->make(IndividualProfileRepositoryInterface::class)->create([
            'account_id' => $account->id,
            'full_name' => $name,
            'governorate_id' => $this->governorate()->id,
        ]);

        return $account;
    }

    private function office(string $email, string $name): Account
    {
        $account = $this->app->make(AccountRepositoryInterface::class)->create([
            'account_type' => AccountType::Organization,
            'email' => $email,
            'password' => 'secret-secret',
            'is_active' => true,
        ]);

        $type = OrganizationType::query()->create([
            'name_ar' => 'مكتب هندسي',
            'name_en' => 'Engineering Office',
            'slug' => 'engineering-office',
            'is_active' => true,
        ]);

        $this->app->make(OrganizationProfileRepositoryInterface::class)->create([
            'account_id' => $account->id,
            'organization_type_id' => $type->id,
            'name' => $name,
            'slug' => 'nile-office',
            'governorate_id' => $this->governorate()->id,
        ]);

        return $account;
    }

    private function governorate(): Governorate
    {
        return Governorate::query()->firstOrCreate(['slug' => 'cairo'], [
            'name_ar' => 'القاهرة',
            'name_en' => 'Cairo',
            'is_active' => true,
        ]);
    }

    private function listingFor(Account $account): EquipmentListing
    {
        $category = EquipmentCategory::query()->firstOrCreate(['slug' => 'total-stations'], [
            'name_ar' => 'توتال ستيشن',
            'name_en' => 'Total Stations',
            'is_active' => true,
            'sort_order' => 1,
            'icon' => 'total-station',
        ]);

        return EquipmentListing::query()->forceCreate([
            'public_id' => (string) Str::ulid(),
            'slug' => 'listing-'.Str::lower((string) Str::ulid()),
            'account_id' => $account->id,
            'direction' => 'offer',
            'deal_type' => 'sale',
            'category_id' => $category->id,
            'title' => 'Leica Total Station',
            'governorate_id' => $this->governorate()->id,
            'whatsapp_number' => '+201001234567',
            'status' => 'active',
            'content_updated_at' => now(),
        ]);
    }
}
