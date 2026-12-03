<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('equipment_listings', function (Blueprint $table) {
            // WHY: nullable and nullOnDelete, because the advertiser may pick "other" and a model can be removed later.
            $table->foreignId('model_id')->nullable()->after('brand_id')
                ->constrained('equipment_models')->nullOnDelete();
            $table->string('model_other')->nullable()->after('model_id');
            // WHY: Never shown to the public. Admins use it for stolen-equipment checks.
            $table->string('serial_number')->nullable()->after('model_other');
            // WHY: Both flags are "as stated by the advertiser". The platform is a mediator, not a verifier.
            $table->boolean('has_calibration_certificate')->default(false)->after('manufacture_year');
            $table->boolean('has_warranty')->default(false)->after('has_calibration_certificate');
        });

        // WHY: The old free-text model_name becomes model_other, so no listing loses its model text.
        DB::table('equipment_listings')->update(['model_other' => DB::raw('model_name')]);

        Schema::table('equipment_listings', function (Blueprint $table) {
            $table->dropColumn('model_name');
        });
    }

    public function down(): void
    {
        Schema::table('equipment_listings', function (Blueprint $table) {
            $table->string('model_name')->nullable()->after('brand_id');
        });

        DB::table('equipment_listings')->update(['model_name' => DB::raw('model_other')]);

        Schema::table('equipment_listings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('model_id');
            $table->dropColumn(['model_other', 'serial_number', 'has_calibration_certificate', 'has_warranty']);
        });
    }
};
