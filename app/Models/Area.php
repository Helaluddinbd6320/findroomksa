<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Area extends Model
{
    protected $fillable = ['city_id', 'name', 'aliases', 'slug', 'lat', 'lng', 'is_active'];

    protected function casts(): array
    {
        return [
            'aliases' => 'array',
            'lat' => 'float',
            'lng' => 'float',
            'is_active' => 'boolean',
        ];
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    /** Rows of area_neighbors where this area is the "from" side (both directions are stored). */
    public function neighborLinks(): HasMany
    {
        return $this->hasMany(AreaNeighbor::class);
    }

    /** Neighbor areas, with pivot level. Used by search and matching later. */
    public function neighbors(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'area_neighbors', 'area_id', 'neighbor_id')
            ->withPivot(['level', 'is_manual']);
    }
}