<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('equipment_models', function (Blueprint $table) {
            // WHY: The uniqueness rule in StoreModelRequest is not enough on its own. Two admins, or a listing
            // save racing an admin save, can both pass the check. The database has to reject the second insert.
            $table->unique(['brand_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::table('equipment_models', function (Blueprint $table) {
            // WHY: MySQL uses this index for the brand_id foreign key and refuses to drop it while the key exists.
            $table->dropForeign(['brand_id']);
            $table->dropUnique(['brand_id', 'name']);
            $table->foreign('brand_id')->references('id')->on('equipment_brands')->cascadeOnDelete();
        });
    }
};
