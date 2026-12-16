<?php

namespace App\Models;

use App\Enums\SupplyType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Concerns\LogsAuditTrail;


class Flat extends Model


{
    use LogsAuditTrail;
    protected $fillable = [
        'area_id', 'label', 'supply_type', 'address_note', 'total_rooms', 'total_bathrooms',
        'kitchen_shared_with', 'location_url', 'broker_id', 'internal_notes',
    ];

    protected $hidden = ['address_note', 'location_url', 'internal_notes'];

    protected function casts(): array
    {
        return ['supply_type' => SupplyType::class];
    }

    protected static function booted(): void
    {
        // Keep the denormalized listings.area_id in sync.
        static::updated(function (Flat $flat) {
            if ($flat->wasChanged('area_id')) {
                $flat->listings()->update(['area_id' => $flat->area_id]);
            }
        });

        // Delete through Eloquent so photo files are removed too.
        static::deleting(function (Flat $flat) {
            $flat->listings->each->delete();
            $flat->photos->each->delete();
        });
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function broker(): BelongsTo
    {
        return $this->belongsTo(Broker::class);
    }

    public function contacts(): HasMany
    {
        return $this->hasMany(FlatContact::class);
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class);
    }

    public function listings(): HasMany
    {
        return $this->hasMany(Listing::class);
    }

    public function photos(): HasMany
    {
        return $this->hasMany(Photo::class);
    }

    public function videos(): HasMany
    {
        return $this->hasMany(Video::class);
    }
}