<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organization_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->unique()->constrained('accounts')->cascadeOnDelete();
            // WHY: restrictOnDelete stops a type or governorate from disappearing
            // while an organization profile still points at it.
            $table->foreignId('organization_type_id')->constrained('organization_types')->restrictOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('about')->nullable();
            $table->foreignId('governorate_id')->constrained('governorates')->restrictOnDelete();
            $table->string('address_text')->nullable();
            $table->string('website_url')->nullable();
            $table->string('whatsapp_number')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organization_profiles');
    }
};
