<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('calibration_centers', function (Blueprint $table) {
            $table->id();
            // WHY: public_id is the ULID used in URLs. id stays the internal key.
            $table->ulid('public_id')->unique();
            $table->string('slug', 191)->unique();
            $table->string('name_ar');
            $table->string('name_en');
            $table->foreignId('governorate_id')->constrained('governorates')->restrictOnDelete();
            $table->string('address')->nullable();
            $table->string('phone')->nullable();
            $table->string('whatsapp_number')->nullable();
            $table->string('website_url')->nullable();
            $table->boolean('is_iso_17025')->default(false);
            $table->string('iso_accreditation_number')->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calibration_centers');
    }
};
