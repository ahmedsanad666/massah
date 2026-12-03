<?php

declare(strict_types=1);

namespace Modules\Calibration\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Modules\Calibration\Data\database\seeders\CalibrationCenterSeeder;
use Modules\Calibration\Data\Models\CalibrationCenter;
use Modules\Catalog\Data\database\seeders\GovernorateSeeder;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Tests\TestCase;

final class CalibrationCenterSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    public function test_seeder_creates_six_centers_with_logos_and_a_second_run_keeps_edits(): void
    {
        $this->seed(GovernorateSeeder::class);
        $this->seed(CalibrationCenterSeeder::class);

        $this->assertSame(6, CalibrationCenter::query()->count());
        $this->assertSame(6, Media::query()->where('collection_name', CalibrationCenter::LOGO)->count());

        $nile = CalibrationCenter::query()
            ->where('slug', 'nile-measurement-calibration-center')
            ->firstOrFail();

        $this->assertSame('sharqia', $nile->governorate->slug);
        $this->assertTrue($nile->is_iso_17025);
        $this->assertSame('042012/1A', $nile->iso_accreditation_number);
        $this->assertSame('+201110420475', $nile->whatsapp_number);
        $this->assertCount(1, $nile->getMedia(CalibrationCenter::LOGO));

        $nile->update([
            'name_ar' => 'اسم معدّل',
            'is_active' => false,
        ]);

        $this->seed(CalibrationCenterSeeder::class);

        $this->assertSame(6, CalibrationCenter::query()->count());
        $this->assertSame(6, Media::query()->where('collection_name', CalibrationCenter::LOGO)->count());

        $nile->refresh();
        $this->assertSame('اسم معدّل', $nile->name_ar);
        $this->assertFalse($nile->is_active);
        $this->assertCount(1, $nile->getMedia(CalibrationCenter::LOGO));
    }
}
