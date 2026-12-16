<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('request_area', function (Blueprint $table) {
            $table->foreignId('request_id')->constrained('requests')->cascadeOnDelete();
            $table->foreignId('area_id')->constrained('areas')->cascadeOnDelete();
            $table->primary(['request_id', 'area_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('request_area');
    }
};