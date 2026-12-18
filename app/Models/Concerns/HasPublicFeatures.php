<?php

namespace App\Models\Concerns;

use App\Support\Labels;
use App\Support\Raw;
use App\Support\SearchCriteria;
use Illuminate\Database\Eloquent\Builder;

trait HasPublicFeatures
{
    /** One scope for the public search page and for request matching (section 5). */
    public function scopeMatching(Builder $query, SearchCriteria $criteria): Builder
    {
        $query->where('listings.status', 'available');

        if ($criteria->maxBudget !== null) {
            $query->where('listings.price', '<=', $criteria->maxBudget);
        }

        if ($areaIds = $criteria->searchAreaIds()) {
            $query->whereIn('listings.area_id', $areaIds);
        }

        if ($criteria->gender) {
            $query->whereIn('listings.gender_policy', [$criteria->gender, 'any']);
        }

        if ($criteria->strict && $criteria->term) {
            $query->where('listings.term', $criteria->term);
        }

        if ($criteria->strict && $criteria->offerType) {
            $query->where('listings.offer_type', $criteria->offerType);
        }

        // Capacity only matters for bed spaces and only when more than one person is looking.
        // A missing beds_available is not treated as "no beds" for a single person.
        $people = max(1, $criteria->peopleCount);
        if ($people > 1) {
            $query->where(fn ($q) => $q
                ->where('listings.offer_type', '!=', 'bed_space')
                ->orWhere('listings.beds_available', '>=', $people));
        }

        if ($criteria->countryId) {
            $countryId = $criteria->countryId;
            $query->where(fn ($q) => $q
                ->whereDoesntHave('countries')
                ->orWhereHas('countries', fn ($c) => $c->where('countries.id', $countryId)));
        }

        return $query;
    }

    public function scopePromotedNow(Builder $query): Builder
    {
        $now = now();

        return $query->whereIn('listings.promotion', ['featured', 'sponsored'])
            ->where('listings.promoted_from', '<=', $now)
            ->where('listings.promoted_until', '>=', $now);
    }

    /** Attribute value with backed enums unwrapped (works whether or not the column is enum-cast). */
    public function rawValue(string $attribute): mixed
    {
        return Raw::of($this->{$attribute});
    }

    public function isPromotedNow(): bool
    {
        return $this->rawValue('status') === 'available'
            && in_array($this->rawValue('promotion'), ['featured', 'sponsored'], true)
            && $this->promoted_from && $this->promoted_until
            && now()->between($this->promoted_from, $this->promoted_until);
    }

    public function publicUrl(?string $src = null): string
    {
        return route('listings.show', array_filter(['code' => $this->code, 'src' => $src]));
    }

    public function offerLabel(): string
    {
        return Labels::OFFER[$this->rawValue('offer_type')] ?? '';
    }

    public function termLabel(): string
    {
        return Labels::TERM[$this->rawValue('term')] ?? '';
    }

    public function genderLabel(): string
    {
        return Labels::GENDER[$this->rawValue('gender_policy')] ?? '';
    }

    public function priceUnit(): string
    {
        return match ($this->rawValue('offer_type')) {
            'bed_space' => 'per bed',
            'private_room' => 'per room',
            default => 'for the whole flat',
        };
    }

    public function priceLabel(): string
    {
        return number_format((int) $this->price).' SAR '.$this->priceUnit();
    }

    public function publicTitle(): string
    {
        return $this->title ?: trim($this->offerLabel().' in '.($this->area?->name ?? 'Riyadh'));
    }

    public function openToLabel(): string
    {
        return $this->countries->isEmpty() ? 'Any country' : $this->countries->pluck('name')->join(', ');
    }

    public function checkedLabel(): ?string
    {
        if (! $this->last_verified_at) {
            return null;
        }

        $days = (int) $this->last_verified_at->copy()->startOfDay()->diffInDays(now()->startOfDay(), true);

        return 'Checked '.match (true) {
            $days <= 0 => 'today',
            $days === 1 => 'yesterday',
            default => $days.' days ago',
        };
    }

    public function availableLabel(): string
    {
        if (! $this->available_from || $this->available_from->copy()->startOfDay()->lte(now()->startOfDay())) {
            return 'Available now';
        }

        return 'Available from '.$this->available_from->format('j M Y');
    }

    public function billingLabel(string $kind): ?string
    {
        $value = $this->rawValue($kind.'_billing');
        if (! $value) {
            return null;
        }

        $label = Labels::BILLING[$value] ?? null;
        $amount = $this->{$kind.'_amount'};

        return $value === 'fixed' && $amount ? $label.' · '.number_format((int) $amount).' SAR' : $label;
    }
}