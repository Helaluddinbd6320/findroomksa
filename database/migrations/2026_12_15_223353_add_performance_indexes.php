<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** @var array<string, array<string, array<int, string>>> table => index name => columns */
    private array $indexes = [
        'listings' => [
            'listings_search_idx' => ['status', 'area_id', 'price'],
            'listings_promo_idx' => ['status', 'promotion', 'promoted_until'],
            'listings_freshness_idx' => ['status', 'last_verified_at'],
        ],
        'requests' => [
            'requests_whatsapp_idx' => ['whatsapp'],
            'requests_status_followup_idx' => ['status', 'follow_up_at'],
        ],
        'matches' => [
            'matches_listing_idx' => ['listing_id', 'score'],
        ],
        'photos' => [
            'photos_listing_cat_idx' => ['listing_id', 'category', 'sort_order'],
            'photos_flat_cat_idx' => ['flat_id', 'category', 'sort_order'],
        ],
        'link_clicks' => [
            'link_clicks_listing_idx' => ['listing_id', 'created_at'],
        ],
        'listing_reports' => [
            'listing_reports_open_idx' => ['listing_id', 'handled_at', 'created_at'],
        ],
    ];

    public function up(): void
    {
        foreach ($this->indexes as $table => $indexes) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            foreach ($indexes as $name => $columns) {
                if (Schema::hasIndex($table, $name)) {
                    continue;
                }

                Schema::table($table, fn (Blueprint $t) => $t->index($columns, $name));
            }
        }
    }

    public function down(): void
    {
        foreach ($this->indexes as $table => $indexes) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            foreach (array_keys($indexes) as $name) {
                if (Schema::hasIndex($table, $name)) {
                    Schema::table($table, fn (Blueprint $t) => $t->dropIndex($name));
                }
            }
        }
    }
};