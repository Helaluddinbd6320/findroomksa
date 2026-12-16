<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('requests', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->string('whatsapp', 20)->index(); // E.164
            $table->boolean('include_nearby')->default(false);
            $table->unsignedInteger('max_budget');
            $table->string('term')->nullable();        // monthly | six_months | yearly, null = any
            $table->string('offer_type')->nullable();  // bed_space | private_room | whole_unit, null = any
            $table->string('gender');                  // male | female | family
            $table->unsignedTinyInteger('people_count')->default(1);
            $table->foreignId('country_id')->nullable()->constrained('countries')->nullOnDelete();
            $table->date('move_in_date')->nullable();
            $table->string('status')->default('new')->index(); // new | link_sent | viewing | rented | lost
            $table->string('source')->nullable();
            $table->timestamp('consent_at')->nullable();
            $table->timestamp('last_contacted_at')->nullable();
            $table->date('follow_up_at')->nullable();
            $table->string('lost_reason')->nullable();
            $table->text('lost_note')->nullable();
            $table->text('internal_notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('requests');
    }
};