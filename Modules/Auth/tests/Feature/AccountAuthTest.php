<?php

declare(strict_types=1);

namespace Modules\Auth\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Accounts\Data\Enums\AccountType;
use Modules\Accounts\Data\Models\Account;
use Modules\Accounts\DataAccess\Contracts\AccountRepositoryInterface;
use Modules\Admins\Data\Models\Admin;
use Modules\Admins\DataAccess\Contracts\AdminRepositoryInterface;
use Tests\TestCase;

final class AccountAuthTest extends TestCase
{
    use RefreshDatabase;

    private function createAccount(
        string $email = 'engineer@massah.test',
        string $password = 'secret-password',
        bool $isActive = true,
    ): Account {
        $accounts = $this->app->make(AccountRepositoryInterface::class);

        return $accounts->create([
            'account_type' => AccountType::Individual,
            'email' => $email,
            'password' => $password,
            'is_active' => $isActive,
        ]);
    }

    private function createAdmin(): Admin
    {
        $admins = $this->app->make(AdminRepositoryInterface::class);

        return $admins->create([
            'name' => 'مشرف اختبار',
            'email' => 'admin@massah.test',
            'password' => 'secret-password',
            'is_active' => true,
        ]);
    }

    public function test_guest_can_view_the_account_login_page(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Auth/Login'));
    }

    public function test_active_account_can_login_updates_last_login_at_and_reaches_home(): void
    {
        $account = $this->createAccount();
        $this->assertNull($account->last_login_at);

        $response = $this->post(route('login.store'), [
            'email' => '  ENGINEER@MASSAH.TEST ',
            'password' => 'secret-password',
        ]);

        $response->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($account, 'web');

        $account->refresh();
        $this->assertNotNull($account->last_login_at);

        $this->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/Home')
                ->where('auth.user.email', 'engineer@massah.test')
                ->where('auth.user.account_type', 'individual')
            );
    }

    public function test_wrong_password_fails_validation_and_stays_unauthenticated(): void
    {
        $this->createAccount();

        $response = $this->from(route('login'))->post(route('login.store'), [
            'email' => 'engineer@massah.test',
            'password' => 'wrong-password',
        ]);

        $response->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest('web');
    }

    public function test_inactive_account_cannot_login(): void
    {
        $this->createAccount(email: 'inactive@massah.test', isActive: false);

        $response = $this->from(route('login'))->post(route('login.store'), [
            'email' => 'inactive@massah.test',
            'password' => 'secret-password',
        ]);

        $response->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest('web');
    }

    public function test_rate_limiting_blocks_after_five_failed_attempts(): void
    {
        $email = 'throttled@massah.test';
        $this->createAccount(email: $email);
        RateLimiter::clear('account-login:'.$email.'|127.0.0.1');

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->from(route('login'))
                ->post(route('login.store'), [
                    'email' => $email,
                    'password' => 'wrong-password',
                ])
                ->assertSessionHasErrors('email');
        }

        $response = $this->from(route('login'))->post(route('login.store'), [
            'email' => $email,
            'password' => 'secret-password',
        ]);

        $response->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest('web');
    }

    public function test_authenticated_account_visiting_login_is_redirected_home(): void
    {
        $account = $this->createAccount();

        $response = $this->actingAs($account, 'web')->get(route('login'));

        $response->assertRedirect(route('home'));
    }

    public function test_admin_logout_keeps_the_account_logged_in(): void
    {
        $account = $this->createAccount();
        $this->createAdmin();

        $this->post(route('login.store'), ['email' => 'engineer@massah.test', 'password' => 'secret-password']);
        $this->post(route('admin.login.store'), ['email' => 'admin@massah.test', 'password' => 'secret-password']);
        $this->post(route('admin.logout'))->assertRedirect(route('admin.login'));

        // WHY: Guards remember their user in memory. Forgetting them makes the checks read the session.
        Auth::forgetGuards();

        $this->assertGuest('admin');
        $this->assertAuthenticatedAs($account, 'web');
    }

    public function test_authenticated_account_can_logout_without_ending_the_admin_session(): void
    {
        $account = $this->createAccount();
        $admin = $this->createAdmin();

        $response = $this->actingAs($account, 'web')
            ->actingAs($admin, 'admin')
            ->post(route('logout'));

        $response->assertRedirect(route('login'));
        $this->assertGuest('web');
        $this->assertAuthenticatedAs($admin, 'admin');
    }
}
