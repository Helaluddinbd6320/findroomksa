<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('area_neighbors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('area_id')->constrained()->cascadeOnDelete();
            $table->foreignId('neighbor_id')->constrained('areas')->cascadeOnDelete();
            $table->string('level', 20); // adjacent | nearby
            $table->boolean('is_manual')->default(false);
            $table->timestamps();

            $table->unique(['area_id', 'neighbor_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('area_neighbors');
    }
};