<?php

namespace App\Models;

use App\Support\Phone;
use App\Support\SearchCriteria;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Concerns\LogsAuditTrail;


class RoomRequest extends Model
{
    use LogsAuditTrail;
    protected $table = 'requests';

    public const OPEN_STATUSES = ['new', 'link_sent', 'viewing'];

    public const STATUSES = [
        'new' => 'New',
        'link_sent' => 'Link sent',
        'viewing' => 'Viewing',
        'rented' => 'Rented',
        'lost' => 'Lost',
    ];

    public const TERMS = ['monthly' => 'Monthly', 'six_months' => '6 months', 'yearly' => 'Yearly'];

    public const OFFER_TYPES = ['bed_space' => 'Bed space', 'private_room' => 'Private room', 'whole_unit' => 'Whole flat'];

    public const GENDERS = ['male' => 'Male', 'female' => 'Female', 'family' => 'Family'];

    public const LOST_REASONS = [
        'price_too_high' => 'Price too high',
        'area_not_available' => 'Area not available',
        'found_elsewhere' => 'Found elsewhere',
        'no_response' => 'No response',
        'other' => 'Other',
    ];

    protected $fillable = [
        'name', 'whatsapp', 'include_nearby', 'max_budget', 'term', 'offer_type', 'gender',
        'people_count', 'country_id', 'move_in_date', 'status', 'source', 'consent_at',
        'last_contacted_at', 'follow_up_at', 'lost_reason', 'lost_note', 'internal_notes',
    ];

    // Private data. Only the masked number is exposed to Filament/JS.
    protected $hidden = ['whatsapp', 'internal_notes'];

    protected $appends = ['whatsapp_masked'];

    protected function casts(): array
    {
        return [
            'include_nearby' => 'boolean',
            'max_budget' => 'integer',
            'people_count' => 'integer',
            'move_in_date' => 'date',
            'consent_at' => 'datetime',
            'last_contacted_at' => 'datetime',
            'follow_up_at' => 'date',
        ];
    }

    protected function whatsapp(): Attribute
    {
        return Attribute::make(set: fn ($value) => Phone::normalize($value) ?? $value);
    }

    protected function whatsappMasked(): Attribute
    {
        return Attribute::make(get: fn ($value, array $attributes) => Phone::mask($attributes['whatsapp'] ?? ''));
    }

    public function areas(): BelongsToMany
    {
        return $this->belongsToMany(Area::class, 'request_area', 'request_id', 'area_id');
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function matches(): HasMany
    {
        return $this->hasMany(ListingMatch::class, 'request_id');
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereIn('status', self::OPEN_STATUSES);
    }

    /** status new/link_sent AND (follow_up_at due, or no follow_up_at and no contact for N days) */
    public function scopeNeedingFollowUp(Builder $query): Builder
    {
        $cutoff = now()->subDays((int) config('matching.follow_up_days'));

        return $query->whereIn('status', ['new', 'link_sent'])
            ->where(function (Builder $w) use ($cutoff) {
                $w->where(fn (Builder $x) => $x->whereNotNull('follow_up_at')->whereDate('follow_up_at', '<=', today()))
                    ->orWhere(fn (Builder $x) => $x->whereNull('follow_up_at')
                        ->whereRaw('COALESCE(last_contacted_at, created_at) <= ?', [$cutoff]));
            });
    }

    /** Single place that maps a request to the shared search/matching criteria. */
    public function toCriteria(): SearchCriteria
    {
        return new SearchCriteria(
            areaIds: $this->areas->pluck('id')->all(),
            includeNearby: (bool) $this->include_nearby,
            maxBudget: $this->max_budget,
            term: $this->term,
            offerType: $this->offer_type,
            gender: $this->gender,
            countryId: $this->country_id,
            peopleCount: (int) $this->people_count,
        );
    }
}