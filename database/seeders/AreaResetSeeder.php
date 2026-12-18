<?php

namespace Database\Seeders;

use App\Models\Area;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AreaResetSeeder extends Seeder
{
    public function run(): void
    {
        // Refuse to delete areas that are still referenced by real data.
        $checks = [
            'listings' => 'area_id',
            'flats' => 'area_id',
            'request_area' => 'area_id',
        ];

        foreach ($checks as $table => $column) {
            if (Schema::hasTable($table) && DB::table($table)->whereNotNull($column)->exists()) {
                $this->command->error("Table '{$table}' still has rows using areas. Nothing was deleted.");
                $this->command->warn('Remove those test rows first, then run this seeder again.');

                return;
            }
        }

        DB::transaction(function () {
            if (Schema::hasTable('area_neighbors')) {
                DB::table('area_neighbors')->delete();
            }

            Area::query()->delete();
        });

        $this->command->info('Old areas deleted. Seeding the new list...');

        $this->call(AreaSeeder::class);
    }
}