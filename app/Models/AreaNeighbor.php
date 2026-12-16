<?php

namespace App\Models;

use App\Enums\NeighborLevel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AreaNeighbor extends Model
{
    protected $fillable = ['area_id', 'neighbor_id', 'level', 'is_manual'];

    protected function casts(): array
    {
        return [
            'level' => NeighborLevel::class,
            'is_manual' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // The relationship is symmetric: always keep the reverse row in sync.
        static::saved(function (self $link): void {
            static::withoutEvents(fn () => static::query()->updateOrCreate(
                ['area_id' => $link->neighbor_id, 'neighbor_id' => $link->area_id],
                ['level' => $link->level, 'is_manual' => $link->is_manual],
            ));
        });

        static::deleted(function (self $link): void {
            static::withoutEvents(fn () => static::query()
                ->where('area_id', $link->neighbor_id)
                ->where('neighbor_id', $link->area_id)
                ->delete());
        });
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function neighbor(): BelongsTo
    {
        return $this->belongsTo(Area::class, 'neighbor_id');
    }
}