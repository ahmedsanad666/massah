<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // WHY: A new migration instead of editing the create migration, so databases
        // that already ran it stay valid. Stores a CategoryIcon key, not a file.
        Schema::table('equipment_categories', function (Blueprint $table) {
            $table->string('icon', 40)->after('sort_order');
        });
    }

    public function down(): void
    {
        Schema::table('equipment_categories', function (Blueprint $table) {
            $table->dropColumn('icon');
        });
    }
};
