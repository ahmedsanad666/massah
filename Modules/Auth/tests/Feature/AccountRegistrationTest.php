<?php

declare(strict_types=1);

namespace Modules\Auth\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Accounts\Business\Notifications\VerifyAccountEmail;
use Modules\Accounts\Data\database\seeders\OrganizationTypeSeeder;
use Modules\Accounts\Data\Models\Account;
use Modules\Accounts\Data\Models\OrganizationProfile;
use Modules\Accounts\DataAccess\Contracts\AccountRepositoryInterface;
use Modules\Accounts\DataAccess\Contracts\OrganizationTypeRepositoryInterface;
use Modules\Catalog\DataAccess\Contracts\GovernorateRepositoryInterface;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Symfony\Component\Mime\RawMessage;
use Tests\TestCase;

final class AccountRegistrationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{governorate_id: int, organization_type_id: int}
     */
    private function referenceIds(): array
    {
        $this->seed(OrganizationTypeSeeder::class);

        $governorate = $this->app->make(GovernorateRepositoryInterface::class)->create([
            'name_ar' => 'القاهرة',
            'name_en' => 'Cairo',
            'slug' => 'cairo',
            'is_active' => true,
        ]);

        $type = $this->app->make(OrganizationTypeRepositoryInterface::class)
            ->findBySlug('engineering-office');

        $this->assertNotNull($type);

        return [
            'governorate_id' => $governorate->id,
            'organization_type_id' => $type->id,
        ];
    }

    /**
     * WHY: Swaps the mail transport for one that always throws, so the tests prove the
     * app survives an SMTP failure without contacting Mailtrap or any real server.
     */
    private function failEveryMailSend(): void
    {
        Mail::extend('failing', fn (): TransportInterface => new class implements TransportInterface
        {
            public function send(RawMessage $message, ?Envelope $envelope = null): ?SentMessage
            {
                throw new TransportException('SMTP is unreachable.');
            }

            public function __toString(): string
            {
                return 'failing';
            }
        });

        config([
            'mail.default' => 'failing',
            'mail.mailers.failing' => ['transport' => 'failing'],
        ]);

        Mail::purge();
    }

    public function test_guest_can_view_the_register_page(): void
    {
        $response = $this->get(route('register'));

        $response->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Auth/Register'));
    }

    public function test_individual_registration_creates_the_profile_and_sends_verification(): void
    {
        Notification::fake();

        $response = $this->post(route('register.store'), [
            'account_type' => 'individual',
            'full_name' => 'م. أحمد الشناوي',
            'email' => 'ahmed@massah.test',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
            'terms' => true,
        ]);

        $response->assertRedirect(route('verification.notice'));

        $account = Account::query()->where('email', 'ahmed@massah.test')->first();

        $this->assertInstanceOf(Account::class, $account);
        $this->assertAuthenticatedAs($account, 'web');
        $this->assertNull($account->email_verified_at);
        $this->assertSame(26, strlen($account->public_id));
        $this->assertDatabaseHas('individual_profiles', [
            'account_id' => $account->id,
            'full_name' => 'م. أحمد الشناوي',
        ]);

        Notification::assertSentTo($account, VerifyAccountEmail::class);
    }

    public function test_organization_registration_stores_a_unique_slug(): void
    {
        Notification::fake();
        $ids = $this->referenceIds();

        $this->post(route('register.store'), [
            'account_type' => 'organization',
            'name' => 'مكتب النيل',
            'organization_type_id' => $ids['organization_type_id'],
            'governorate_id' => $ids['governorate_id'],
            'address_text' => 'شارع التحرير، القاهرة',
            'website_url' => 'https://nile.example',
            'email' => 'nile@massah.test',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
            'terms' => true,
        ])->assertRedirect(route('verification.notice'));

        $this->post(route('logout'));

        $this->post(route('register.store'), [
            'account_type' => 'organization',
            'name' => 'Delta Office',
            'organization_type_id' => $ids['organization_type_id'],
            'governorate_id' => $ids['governorate_id'],
            'address_text' => 'شارع التحرير، القاهرة',
            'website_url' => 'https://delta-one.example',
            'email' => 'delta-one@massah.test',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
            'terms' => true,
        ])->assertRedirect(route('verification.notice'));

        $this->post(route('logout'));

        $this->post(route('register.store'), [
            'account_type' => 'organization',
            'name' => 'Delta Office',
            'organization_type_id' => $ids['organization_type_id'],
            'governorate_id' => $ids['governorate_id'],
            'address_text' => 'شارع التحرير، القاهرة',
            'website_url' => 'https://delta-two.example',
            'email' => 'delta-two@massah.test',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
            'terms' => true,
        ])->assertRedirect(route('verification.notice'));

        $slugs = OrganizationProfile::query()->orderBy('id')->pluck('slug')->all();

        $this->assertCount(3, $slugs);
        $this->assertNotContains('', $slugs);
        $this->assertSame(['delta-office', 'delta-office-2'], array_slice($slugs, 1));
    }

    public function test_duplicate_email_and_password_mismatch_fail_validation(): void
    {
        $accounts = $this->app->make(AccountRepositoryInterface::class);
        $accounts->create([
            'account_type' => 'individual',
            'email' => 'ahmed@massah.test',
            'password' => 'secret-password',
            'is_active' => true,
        ]);

        $this->from(route('register'))->post(route('register.store'), [
            'account_type' => 'individual',
            'full_name' => 'م. أحمد',
            'email' => 'ahmed@massah.test',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
            'terms' => true,
        ])->assertRedirect(route('register'))
            ->assertSessionHasErrors('email');

        $this->from(route('register'))->post(route('register.store'), [
            'account_type' => 'individual',
            'full_name' => 'م. أحمد',
            'email' => 'other@massah.test',
            'password' => 'secret-password',
            'password_confirmation' => 'different-password',
            'terms' => true,
        ])->assertRedirect(route('register'))
            ->assertSessionHasErrors('password');

        $this->assertGuest('web');
    }

    public function test_signed_verification_link_sets_email_verified_at(): void
    {
        $accounts = $this->app->make(AccountRepositoryInterface::class);
        $account = $accounts->create([
            'account_type' => 'individual',
            'email' => 'ahmed@massah.test',
            'password' => 'secret-password',
            'is_active' => true,
        ]);

        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
            'public_id' => $account->public_id,
            'hash' => sha1($account->email),
        ]);

        $this->actingAs($account, 'web')
            ->get($url)
            ->assertRedirect(route('home'));

        $account->refresh();
        $this->assertNotNull($account->email_verified_at);
    }

    public function test_verification_link_with_a_bad_hash_is_rejected(): void
    {
        $accounts = $this->app->make(AccountRepositoryInterface::class);
        $account = $accounts->create([
            'account_type' => 'individual',
            'email' => 'ahmed@massah.test',
            'password' => 'secret-password',
            'is_active' => true,
        ]);

        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
            'public_id' => $account->public_id,
            'hash' => sha1('not-the-email'),
        ]);

        $this->actingAs($account, 'web')->get($url)->assertForbidden();

        $account->refresh();
        $this->assertNull($account->email_verified_at);
    }

    public function test_an_inactive_organization_type_is_rejected(): void
    {
        $ids = $this->referenceIds();

        $type = $this->app->make(OrganizationTypeRepositoryInterface::class)
            ->findBySlug('engineering-office');

        $this->assertNotNull($type);
        $type->forceFill(['is_active' => false])->save();

        $this->post(route('register.store'), [
            'account_type' => 'organization',
            'name' => 'مكتب النيل',
            'organization_type_id' => $ids['organization_type_id'],
            'governorate_id' => $ids['governorate_id'],
            'address_text' => 'شارع التحرير، القاهرة',
            'email' => 'nile@massah.test',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
            'terms' => true,
        ])->assertSessionHasErrors('organization_type_id');

        $this->assertGuest('web');
        $this->assertDatabaseMissing('accounts', ['email' => 'nile@massah.test']);
    }

    public function test_authenticated_account_visiting_register_is_redirected_home(): void
    {
        $accounts = $this->app->make(AccountRepositoryInterface::class);
        $account = $accounts->create([
            'account_type' => 'individual',
            'email' => 'ahmed@massah.test',
            'password' => 'secret-password',
            'is_active' => true,
        ]);

        $this->actingAs($account, 'web')
            ->get(route('register'))
            ->assertRedirect(route('home'));
    }

    public function test_registration_succeeds_when_the_verification_email_cannot_be_sent(): void
    {
        $this->failEveryMailSend();

        $response = $this->post(route('register.store'), [
            'account_type' => 'individual',
            'full_name' => 'م. أحمد الشناوي',
            'email' => 'ahmed@massah.test',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
            'terms' => true,
        ]);

        // The account is saved before the mail is sent, so the user must land on the notice page, not a 500.
        $response->assertRedirect(route('verification.notice'))
            ->assertSessionHas('error');

        $account = Account::query()->where('email', 'ahmed@massah.test')->first();

        $this->assertInstanceOf(Account::class, $account);
        $this->assertAuthenticatedAs($account, 'web');
        $this->assertNull($account->email_verified_at);
        $this->assertDatabaseHas('individual_profiles', ['account_id' => $account->id]);
    }

    public function test_resend_reports_an_error_when_the_email_cannot_be_sent(): void
    {
        $this->failEveryMailSend();

        $accounts = $this->app->make(AccountRepositoryInterface::class);
        $account = $accounts->create([
            'account_type' => 'individual',
            'email' => 'ahmed@massah.test',
            'password' => 'secret-password',
            'is_active' => true,
        ]);

        $this->actingAs($account, 'web')
            ->from(route('verification.notice'))
            ->post(route('verification.send'))
            ->assertRedirect(route('verification.notice'))
            ->assertSessionHas('error');

        $account->refresh();
        $this->assertNull($account->email_verified_at);
    }
}
