<?php

declare(strict_types=1);

namespace Modules\Auth\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Admins\Data\Models\Admin;
use Modules\Admins\DataAccess\Contracts\AdminRepositoryInterface;
use Tests\TestCase;

final class AdminAuthTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(
        string $email = 'admin@massah.test',
        string $password = 'secret-password',
        bool $isActive = true,
    ): Admin {
        $admins = $this->app->make(AdminRepositoryInterface::class);

        return $admins->create([
            'name' => 'مشرف اختبار',
            'email' => $email,
            'password' => $password,
            'is_active' => $isActive,
        ]);
    }

    public function test_guest_visiting_admin_dashboard_is_redirected_to_admin_login(): void
    {
        $response = $this->get(route('admin.dashboard'));

        $response->assertRedirect(route('admin.login'));
    }

    public function test_guest_can_view_admin_login_page(): void
    {
        $response = $this->get(route('admin.login'));

        $response->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Admin/Auth/Login'));
    }

    public function test_active_admin_can_login_updates_last_login_at_and_reaches_dashboard(): void
    {
        $admin = $this->createAdmin();
        $this->assertNull($admin->last_login_at);

        $response = $this->post(route('admin.login.store'), [
            'email' => '  ADMIN@MASSAH.TEST ',
            'password' => 'secret-password',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin, 'admin');

        $admin->refresh();
        $this->assertNotNull($admin->last_login_at);

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Dashboard/Index')
                ->where('auth.admin.email', 'admin@massah.test')
                ->where('auth.admin.name', 'مشرف اختبار')
            );
    }

    public function test_wrong_password_fails_validation_and_stays_unauthenticated(): void
    {
        $this->createAdmin();

        $response = $this->from(route('admin.login'))->post(route('admin.login.store'), [
            'email' => 'admin@massah.test',
            'password' => 'wrong-password',
        ]);

        $response->assertRedirect(route('admin.login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest('admin');
    }

    public function test_inactive_admin_cannot_login(): void
    {
        $this->createAdmin(email: 'inactive@massah.test', isActive: false);

        $response = $this->from(route('admin.login'))->post(route('admin.login.store'), [
            'email' => 'inactive@massah.test',
            'password' => 'secret-password',
        ]);

        $response->assertRedirect(route('admin.login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest('admin');
    }

    public function test_rate_limiting_blocks_after_five_failed_attempts(): void
    {
        $email = 'throttled@massah.test';
        $this->createAdmin(email: $email);
        RateLimiter::clear('admin-login:'.$email.'|127.0.0.1');

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->from(route('admin.login'))
                ->post(route('admin.login.store'), [
                    'email' => $email,
                    'password' => 'wrong-password',
                ])
                ->assertSessionHasErrors('email');
        }

        // Sixth attempt with the correct password is still blocked by the limiter.
        $response = $this->from(route('admin.login'))->post(route('admin.login.store'), [
            'email' => $email,
            'password' => 'secret-password',
        ]);

        $response->assertRedirect(route('admin.login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest('admin');
    }

    public function test_authenticated_admin_visiting_login_is_redirected_to_dashboard(): void
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin, 'admin')->get(route('admin.login'));

        $response->assertRedirect(route('admin.dashboard'));
    }

    public function test_authenticated_admin_can_logout(): void
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin, 'admin')->post(route('admin.logout'));

        $response->assertRedirect(route('admin.login'));
        $this->assertGuest('admin');
    }
}
