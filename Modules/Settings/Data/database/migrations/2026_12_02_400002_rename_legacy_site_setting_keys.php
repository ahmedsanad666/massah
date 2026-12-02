<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * @var array<string, array{0: string, 1: string}> old key => [new key, new group]
     */
    private const RENAMES = [
        'site_name' => ['site_name_ar', 'general'],
        'site_title' => ['meta_title_ar', 'seo'],
        'site_description' => ['meta_description_ar', 'seo'],
        'default_og_image' => ['og_image', 'brand'],
    ];

    public function up(): void
    {
        foreach (self::RENAMES as $old => [$new, $group]) {
            // WHY: Skip when the new key already exists so the migration is safe to re-run
            // and never collides with the unique index on `key`.
            if (DB::table('site_settings')->where('key', $new)->exists()) {
                continue;
            }

            DB::table('site_settings')
                ->where('key', $old)
                ->update(['key' => $new, 'group' => $group]);
        }
    }

    public function down(): void
    {
        foreach (self::RENAMES as $old => [$new]) {
            if (DB::table('site_settings')->where('key', $old)->exists()) {
                continue;
            }

            DB::table('site_settings')->where('key', $new)->update([
                'key' => $old,
                'group' => $old === 'site_name' ? 'general' : 'seo',
            ]);
        }
    }
};
