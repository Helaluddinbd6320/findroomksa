<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('listings', function (Blueprint $table) {
            $table->id();
            $table->string('code', 12)->unique();
            $table->foreignId('flat_id')->constrained()->cascadeOnDelete();
            $table->foreignId('room_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('area_id')->constrained()->restrictOnDelete();
            $table->string('title')->nullable();
            $table->string('offer_type');
            $table->unsignedTinyInteger('bedrooms')->nullable();
            $table->unsignedTinyInteger('beds_available')->nullable();
            $table->string('gender_policy');
            $table->string('nationality_note')->nullable();
            $table->unsignedInteger('price');
            $table->string('term');
            $table->boolean('furnished')->nullable();
            $table->string('bathroom_type');
            $table->unsignedTinyInteger('bathroom_shared_with')->nullable();
            $table->string('electricity_billing')->default('included');
            $table->unsignedInteger('electricity_amount')->nullable();
            $table->string('water_billing')->default('included');
            $table->unsignedInteger('water_amount')->nullable();
            $table->unsignedInteger('deposit')->nullable();
            $table->date('available_from');
            $table->string('status')->default('draft');
            $table->timestamp('last_verified_at')->nullable();
            $table->boolean('needs_verification')->default(false);
            $table->string('promotion')->default('none');
            $table->dateTime('promoted_from')->nullable();
            $table->dateTime('promoted_until')->nullable();
            $table->string('promotion_note')->nullable();
            $table->foreignId('broker_id')->nullable()->constrained()->nullOnDelete();
            $table->text('internal_notes')->nullable();
            $table->timestamps();

            $table->index(['status', 'area_id']);
            $table->index(['status', 'promotion', 'promoted_until']);
        });

        Schema::create('listing_countries', function (Blueprint $table) {
            $table->foreignId('listing_id')->constrained()->cascadeOnDelete();
            $table->foreignId('country_id')->constrained()->cascadeOnDelete();
            $table->primary(['listing_id', 'country_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('listing_countries');
        Schema::dropIfExists('listings');
    }
};
