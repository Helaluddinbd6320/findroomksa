<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('countries', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('code', 3)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('brokers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone', 20)->nullable();
            $table->string('license_no')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('flats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('area_id')->constrained()->restrictOnDelete();
            $table->string('label');
            $table->string('supply_type');
            $table->text('address_note')->nullable();
            $table->unsignedTinyInteger('total_rooms')->default(1);
            $table->unsignedTinyInteger('total_bathrooms')->default(1);
            $table->unsignedTinyInteger('kitchen_shared_with')->nullable();
            $table->string('location_url', 500)->nullable();
            $table->foreignId('broker_id')->nullable()->constrained()->nullOnDelete();
            $table->text('internal_notes')->nullable();
            $table->timestamps();
        });

        Schema::create('flat_contacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('flat_id')->constrained()->cascadeOnDelete();
            $table->string('role');
            $table->string('name');
            $table->string('phone', 20);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('flat_id')->constrained()->cascadeOnDelete();
            $table->string('label');
            $table->unsignedTinyInteger('beds_total')->default(1);
            $table->boolean('is_occupied')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rooms');
        Schema::dropIfExists('flat_contacts');
        Schema::dropIfExists('flats');
        Schema::dropIfExists('brokers');
        Schema::dropIfExists('countries');
    }
};
