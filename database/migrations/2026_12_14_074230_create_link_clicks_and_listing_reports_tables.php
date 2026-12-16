<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('link_clicks')) {
            Schema::create('link_clicks', function (Blueprint $table) {
                $table->id();
                $table->foreignId('listing_id')->constrained()->cascadeOnDelete();
                $table->string('event', 20)->default('view'); // view | whatsapp
                $table->string('src', 50)->nullable();
                $table->string('referrer', 190)->nullable(); // host only
                $table->timestamp('created_at')->useCurrent();
                $table->index(['listing_id', 'created_at']);
                $table->index(['src', 'created_at']);
            });
        } elseif (! Schema::hasColumn('link_clicks', 'event')) {
            Schema::table('link_clicks', function (Blueprint $table) {
                $table->string('event', 20)->default('view')->after('listing_id');
            });
        }

        if (! Schema::hasTable('listing_reports')) {
            Schema::create('listing_reports', function (Blueprint $table) {
                $table->id();
                $table->foreignId('listing_id')->constrained()->cascadeOnDelete();
                $table->string('reason', 20); // rented | wrong_info | unreachable | other
                $table->text('note')->nullable();
                $table->string('ip_hash', 64)->nullable();
                $table->timestamp('created_at')->useCurrent();
                $table->timestamp('handled_at')->nullable();
                $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
                $table->index(['listing_id', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('listing_reports');
        Schema::dropIfExists('link_clicks');
    }
};