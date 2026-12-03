<?php

declare(strict_types=1);

namespace Modules\Calibration\Tests\Feature;

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Admins\Data\database\seeders\PermissionSeeder;
use Modules\Admins\Data\database\seeders\RoleSeeder;
use Modules\Admins\Data\Models\Admin;
use Modules\Admins\DataAccess\Contracts\AdminRepositoryInterface;
use Modules\Calibration\Data\Models\CalibrationCenter;
use Modules\Catalog\Data\Models\Governorate;
use Modules\Core\Enums\Permission;
use Tests\TestCase;

final class CalibrationCenterAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    public function test_guest_is_redirected_to_admin_login(): void
    {
        $this->get(route('admin.calibration-centers.index'))->assertRedirect(route('admin.login'));
    }

    public function test_admin_without_permission_is_forbidden_everywhere(): void
    {
        $this->seed(PermissionSeeder::class);

        $admin = $this->admin('editor@massah.test');
        $center = $this->center();

        $this->actingAs($admin, 'admin')->get(route('admin.calibration-centers.index'))->assertForbidden();
        $this->actingAs($admin, 'admin')
            ->post(route('admin.calibration-centers.store'), $this->payload())
            ->assertForbidden();
        $this->actingAs($admin, 'admin')
            ->put(route('admin.calibration-centers.update', $center), $this->payload())
            ->assertForbidden();
        $this->actingAs($admin, 'admin')
            ->patch(route('admin.calibration-centers.active', $center))
            ->assertForbidden();
        $this->actingAs($admin, 'admin')
            ->delete(route('admin.calibration-centers.destroy', $center))
            ->assertForbidden();

        $this->assertDatabaseHas('calibration_centers', ['id' => $center->id]);
    }

    public function test_a_view_only_admin_can_list_but_not_write(): void
    {
        $this->seed(PermissionSeeder::class);

        $admin = $this->admin('viewer@massah.test');
        $admin->givePermissionTo(Permission::CalibrationCentersView->value);

        $this->actingAs($admin, 'admin')->get(route('admin.calibration-centers.index'))->assertOk();
        $this->actingAs($admin, 'admin')
            ->post(route('admin.calibration-centers.store'), $this->payload())
            ->assertForbidden();
    }

    public function test_index_renders_centers_with_public_ids_and_never_the_internal_id(): void
    {
        $admin = $this->superAdmin();
        $center = $this->center();

        $this->actingAs($admin, 'admin')
            ->get(route('admin.calibration-centers.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Calibration/Centers/Index')
                ->has('centers', 1)
                ->where('centers.0.public_id', $center->public_id)
                ->where('centers.0.governorate_name', 'القاهرة')
                ->where('centers.0.logo_url', null)
                ->missing('centers.0.id')
                ->has('options.governorates', 1));
    }

    public function test_create_stores_the_center_with_a_ulid_and_slug(): void
    {
        $admin = $this->superAdmin();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.calibration-centers.store'), $this->payload())
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $center = CalibrationCenter::query()->firstOrFail();

        $this->assertSame(26, strlen($center->public_id));
        $this->assertSame('survey-calibration-lab', $center->slug);
        $this->assertTrue($center->is_active);
        $this->assertFalse($center->is_iso_17025);
    }

    public function test_a_second_center_with_the_same_english_name_gets_a_slug_suffix(): void
    {
        $admin = $this->superAdmin();

        $this->actingAs($admin, 'admin')->post(route('admin.calibration-centers.store'), $this->payload());
        $this->actingAs($admin, 'admin')->post(route('admin.calibration-centers.store'), $this->payload());

        $this->assertSame(
            ['survey-calibration-lab', 'survey-calibration-lab-2'],
            CalibrationCenter::query()->orderBy('id')->pluck('slug')->all(),
        );
    }

    public function test_the_iso_number_is_required_for_accredited_centers_and_dropped_otherwise(): void
    {
        $admin = $this->superAdmin();

        $this->actingAs($admin, 'admin')
            ->from(route('admin.calibration-centers.index'))
            ->post(route('admin.calibration-centers.store'), $this->payload(['is_iso_17025' => true]))
            ->assertSessionHasErrors('iso_accreditation_number');

        $this->actingAs($admin, 'admin')
            ->post(route('admin.calibration-centers.store'), $this->payload([
                'is_iso_17025' => false,
                'iso_accreditation_number' => 'LEFTOVER',
            ]))
            ->assertSessionHasNoErrors();

        $this->assertNull(CalibrationCenter::query()->firstOrFail()->iso_accreditation_number);
    }

    public function test_invalid_input_is_rejected(): void
    {
        $admin = $this->superAdmin();

        $this->actingAs($admin, 'admin')
            ->from(route('admin.calibration-centers.index'))
            ->post(route('admin.calibration-centers.store'), $this->payload([
                'name_ar' => '',
                'governorate_id' => 9999,
                'whatsapp_number' => '0100',
                'website_url' => 'javascript:alert(1)',
            ]))
            ->assertSessionHasErrors(['name_ar', 'governorate_id', 'whatsapp_number', 'website_url']);

        $this->assertSame(0, CalibrationCenter::query()->count());
    }

    public function test_a_logo_can_be_uploaded_replaced_and_removed(): void
    {
        $admin = $this->superAdmin();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.calibration-centers.store'), $this->payload([
                'logo' => UploadedFile::fake()->image('logo.png', 300, 300),
            ]))
            ->assertSessionHasNoErrors();

        $center = CalibrationCenter::query()->firstOrFail();
        $this->assertCount(1, $center->getMedia(CalibrationCenter::LOGO));

        // A new upload replaces the old file (single-file collection).
        $this->actingAs($admin, 'admin')
            ->put(route('admin.calibration-centers.update', $center), $this->payload([
                'logo' => UploadedFile::fake()->image('new.jpg', 300, 300),
            ]))
            ->assertSessionHasNoErrors();

        $this->assertCount(1, $center->refresh()->getMedia(CalibrationCenter::LOGO));

        $this->actingAs($admin, 'admin')
            ->put(route('admin.calibration-centers.update', $center), $this->payload(['remove_logo' => true]))
            ->assertSessionHasNoErrors();

        $this->assertCount(0, $center->refresh()->getMedia(CalibrationCenter::LOGO));
    }

    public function test_a_non_image_logo_is_rejected(): void
    {
        $admin = $this->superAdmin();

        $this->actingAs($admin, 'admin')
            ->from(route('admin.calibration-centers.index'))
            ->post(route('admin.calibration-centers.store'), $this->payload([
                'logo' => UploadedFile::fake()->create('logo.pdf', 100, 'application/pdf'),
            ]))
            ->assertSessionHasErrors('logo');

        $this->assertSame(0, CalibrationCenter::query()->count());
    }

    public function test_update_changes_fields_but_keeps_the_slug_and_public_id(): void
    {
        $admin = $this->superAdmin();
        $center = $this->center();
        $slug = $center->slug;
        $publicId = $center->public_id;

        $this->actingAs($admin, 'admin')
            ->put(route('admin.calibration-centers.update', $center), $this->payload([
                'name_ar' => 'اسم جديد',
                'name_en' => 'Brand New Name',
                'is_iso_17025' => true,
                'iso_accreditation_number' => 'ISO-123',
                'is_active' => false,
            ]))
            ->assertSessionHasNoErrors();

        $center->refresh();

        $this->assertSame('اسم جديد', $center->name_ar);
        $this->assertTrue($center->is_iso_17025);
        $this->assertSame('ISO-123', $center->iso_accreditation_number);
        $this->assertFalse($center->is_active);
        $this->assertSame($slug, $center->slug);
        $this->assertSame($publicId, $center->public_id);
    }

    public function test_active_toggle_and_delete(): void
    {
        $admin = $this->superAdmin();
        $center = $this->center();

        $this->actingAs($admin, 'admin')
            ->patch(route('admin.calibration-centers.active', $center))
            ->assertRedirect();
        $this->assertFalse($center->refresh()->is_active);

        $this->actingAs($admin, 'admin')
            ->delete(route('admin.calibration-centers.destroy', $center))
            ->assertRedirect();
        $this->assertDatabaseMissing('calibration_centers', ['id' => $center->id]);
    }

    public function test_a_governorate_with_centers_cannot_be_deleted(): void
    {
        $center = $this->center();

        $this->expectException(QueryException::class);

        $center->governorate->delete();
    }

    // --------------------------------------------------------------- helpers

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'name_ar' => 'معمل المعايرة للمساحة',
            'name_en' => 'Survey Calibration Lab',
            'governorate_id' => $this->governorate()->id,
            'address' => '12 شارع التحرير',
            'phone' => '0225740000',
            'whatsapp_number' => '+201001234567',
            'website_url' => 'https://example.com',
            'is_iso_17025' => false,
            'is_active' => true,
            'sort_order' => 0,
            ...$overrides,
        ];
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

    private function governorate(): Governorate
    {
        return Governorate::query()->firstOrCreate(['slug' => 'cairo'], [
            'name_ar' => 'القاهرة',
            'name_en' => 'Cairo',
            'is_active' => true,
        ]);
    }

    private function center(): CalibrationCenter
    {
        return CalibrationCenter::query()->create([
            'slug' => 'survey-calibration-lab',
            'name_ar' => 'معمل المعايرة للمساحة',
            'name_en' => 'Survey Calibration Lab',
            'governorate_id' => $this->governorate()->id,
            'is_active' => true,
        ]);
    }
}
