<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('equipment_listing_accessory', function (Blueprint $table) {
            $table->id();
            $table->foreignId('listing_id')->constrained('equipment_listings')->cascadeOnDelete();
            $table->foreignId('accessory_id')->constrained('accessories')->cascadeOnDelete();
            // WHY: A listing can include several of one accessory (2 batteries, 1 tripod).
            $table->unsignedTinyInteger('quantity')->default(1);
            $table->timestamps();

            $table->unique(['listing_id', 'accessory_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('equipment_listing_accessory');
    }
};
