<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admins', function (Blueprint $table): void {
            // WHY: public_id is the ULID used in admin URLs. id stays the internal key.
            $table->ulid('public_id')->nullable()->unique()->after('id');
        });

        DB::table('admins')->whereNull('public_id')->orderBy('id')->lazyById()->each(function (object $admin): void {
            DB::table('admins')->where('id', $admin->id)->update([
                'public_id' => (string) Str::ulid(),
            ]);
        });

        Schema::table('admins', function (Blueprint $table): void {
            $table->ulid('public_id')->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('admins', function (Blueprint $table): void {
            $table->dropUnique(['public_id']);
            $table->dropColumn('public_id');
        });
    }
};
