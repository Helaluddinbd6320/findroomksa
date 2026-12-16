@include('public.partials.request-styles')

@php
    // areaIds may hold ids or slugs depending on SearchCriteria. Resolve both to ids.
    $rawAreas = collect((array) $criteria->areaIds);
    $areaIds = \App\Models\Area::query()
        ->where('is_active', true)
        ->where(fn ($q) => $q->whereIn('slug', $rawAreas->map(fn ($v) => (string) $v))
            ->orWhereIn('id', $rawAreas->filter(fn ($v) => is_numeric($v))))
        ->pluck('id');
@endphp

<div class="rq-card">
    <h3>Didn't find the right one?</h3>
    <p class="rq-muted">Leave your WhatsApp number and we'll send you new rooms that match these filters.</p>

    @if ($areaIds->isEmpty())
        <div class="rq-form">
            <a href="{{ route('requests.create', ['src' => request('src')]) }}" class="rq-btn">Tell us what you need</a>
        </div>
    @else
        <form method="POST" action="{{ route('requests.store') }}" class="rq-form">
            @csrf
            <input type="hidden" name="src" value="{{ request('src') }}">

            @foreach ($areaIds as $id)
                <input type="hidden" name="area_ids[]" value="{{ $id }}">
            @endforeach

            <input type="hidden" name="include_nearby" value="{{ $criteria->includeNearby ? 1 : 0 }}">
            <input type="hidden" name="term" value="{{ $criteria->term }}">
            <input type="hidden" name="offer_type" value="{{ $criteria->offerType }}">
            <input type="hidden" name="country_id" value="{{ is_numeric($criteria->countryId) ? $criteria->countryId : '' }}">

            @if ($criteria->maxBudget)
                <input type="hidden" name="max_budget" value="{{ $criteria->maxBudget }}">
            @else
                <div>
                    <label class="rq-label" for="nc_budget">Maximum budget (SAR)</label>
                    <input class="rq-input" id="nc_budget" type="number" name="max_budget" min="1" required placeholder="e.g. 1500">
                </div>
            @endif

            @if (in_array($criteria->gender, ['male', 'female', 'family'], true))
                <input type="hidden" name="gender" value="{{ $criteria->gender }}">
            @else
                <div>
                    <label class="rq-label" for="nc_gender">Suitable for</label>
                    <select class="rq-input" id="nc_gender" name="gender" required>
                        <option value="">Choose…</option>
                        <option value="male">Male</option>
                        <option value="female">Female</option>
                        <option value="family">Family</option>
                    </select>
                </div>
            @endif

            <div>
                <label class="rq-label" for="nc_whatsapp">WhatsApp number</label>
                <input class="rq-input" id="nc_whatsapp" type="tel" name="whatsapp" required placeholder="05xxxxxxxx" autocomplete="tel">
            </div>

            @if ($errors->any())
                <div class="rq-error">{{ $errors->first() }}</div>
            @endif

            <button class="rq-btn" type="submit">Notify me</button>
            <p class="rq-note">We use your number only to send matching rooms.</p>
        </form>
    @endif
</div>