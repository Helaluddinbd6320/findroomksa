<?php

namespace App\Models;

use App\Enums\BathroomType;
use App\Enums\BillingType;
use App\Enums\GenderPolicy;
use App\Enums\ListingStatus;
use App\Enums\OfferType;
use App\Enums\Promotion;
use App\Enums\Term;
use App\Models\Concerns\HasPublicFeatures;
use App\Models\Concerns\LogsAuditTrail;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Listing extends Model
{
    use HasPublicFeatures, LogsAuditTrail;

    protected $guarded = ['id', 'code'];

    protected $hidden = ['promotion_note', 'internal_notes'];

    protected function casts(): array
    {
        return [
            'offer_type' => OfferType::class,
            'gender_policy' => GenderPolicy::class,
            'term' => Term::class,
            'bathroom_type' => BathroomType::class,
            'electricity_billing' => BillingType::class,
            'water_billing' => BillingType::class,
            'status' => ListingStatus::class,
            'promotion' => Promotion::class,
            'furnished' => 'boolean',
            'needs_verification' => 'boolean',
            'available_from' => 'date',
            'last_verified_at' => 'datetime',
            'promoted_from' => 'datetime',
            'promoted_until' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Listing $listing) {
            $listing->code = static::nextCode();
            $listing->last_verified_at ??= now();
        });

        static::saving(function (Listing $listing) {
            // The area always follows the flat, so search and matching never see a stale area.
            $listing->area_id = Flat::whereKey($listing->flat_id)->value('area_id') ?? $listing->area_id;

            $listing->normalizeFields();
            $listing->assertRoomBelongsToFlat();
        });

        static::deleting(fn (Listing $listing) => $listing->photos->each->delete());
    }

    /** Next code like R-1042. A unique index guards against races. */
    public static function nextCode(): string
    {
        $prefix = config('listings.code_prefix');
        $max = (int) static::query()->max(DB::raw('CAST(SUBSTR(code, '.(strlen($prefix) + 1).') AS UNSIGNED)'));

        return $prefix.max($max + 1, (int) config('listings.code_start'));
    }

    /** Clear fields that do not apply to the chosen offer type / options. */
    protected function normalizeFields(): void
    {
        match ($this->offer_type) {
            OfferType::WholeUnit => $this->forceFill(['room_id' => null, 'beds_available' => null]),
            OfferType::PrivateRoom => $this->forceFill(['bedrooms' => null, 'beds_available' => null]),
            OfferType::BedSpace => $this->forceFill(['bedrooms' => null]),
            default => null,
        };

        if ($this->bathroom_type === BathroomType::Attached) {
            $this->bathroom_shared_with = null;
        }
        if ($this->electricity_billing !== BillingType::Fixed) {
            $this->electricity_amount = null;
        }
        if ($this->water_billing !== BillingType::Fixed) {
            $this->water_amount = null;
        }
    }

    /** A room can only be offered from its own flat. */
    protected function assertRoomBelongsToFlat(): void
    {
        if (! $this->room_id) {
            return;
        }

        $belongs = Room::query()->whereKey($this->room_id)->where('flat_id', $this->flat_id)->exists();

        if (! $belongs) {
            throw ValidationException::withMessages([
                'room_id' => 'The selected room does not belong to this flat.',
            ]);
        }
    }

    public function flat(): BelongsTo
    {
        return $this->belongsTo(Flat::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function broker(): BelongsTo
    {
        return $this->belongsTo(Broker::class);
    }

    public function countries(): BelongsToMany
    {
        return $this->belongsToMany(Country::class, 'listing_countries');
    }

    public function cover(): HasOne
    {
        return $this->hasOne(Photo::class)->ofMany(['sort_order' => 'min', 'id' => 'min'], fn ($query) => $query->where('category', 'room'));
    }

    public function photos(): HasMany
    {
        return $this->hasMany(Photo::class);
    }

    public function videos(): HasMany
    {
        return $this->hasMany(Video::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(ListingReport::class);
    }
}