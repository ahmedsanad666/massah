<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('equipment_listings', function (Blueprint $table) {
            $table->id();
            // WHY: public_id is the ULID used in URLs. id stays the internal key.
            $table->ulid('public_id')->unique();
            $table->string('slug', 191)->unique();
            $table->foreignId('account_id')->constrained('accounts')->restrictOnDelete();
            $table->enum('direction', ['offer', 'request']);
            $table->enum('deal_type', ['sale', 'rent']);
            $table->foreignId('category_id')->constrained('equipment_categories')->restrictOnDelete();
            $table->foreignId('brand_id')->nullable()->constrained('equipment_brands')->nullOnDelete();
            $table->string('model_name')->nullable();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('seo_description', 300)->nullable();
            $table->enum('condition', ['new', 'used', 'refurbished'])->nullable();
            $table->smallInteger('manufacture_year')->nullable();
            $table->foreignId('governorate_id')->constrained('governorates')->restrictOnDelete();
            $table->string('whatsapp_number');
            // WHY: No default. A write has to choose active, closed, or hidden.
            $table->enum('status', ['active', 'closed', 'hidden']);
            $table->foreignId('moderated_by_admin_id')
                ->nullable()
                ->constrained('admins')
                ->nullOnDelete();
            $table->text('moderation_note')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamp('content_updated_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('equipment_listings');
    }
};
