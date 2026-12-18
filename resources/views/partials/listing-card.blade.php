@php
    $cover = $listing->photos->first();
    $badge = $listing->isPromotedNow() ? ($listing->rawValue('promotion') === 'sponsored' ? 'Sponsored' : 'Featured') : null;
    $nearby = in_array($listing->proximity, ['adjacent', 'nearby'], true);

    // Reason tags: only on the room page's related section (price_relation is set there).
    $priceRelation = $listing->getAttribute('price_relation');
    $showReason = $priceRelation !== null;

    if ($showReason) {
        $areaTag = match ($listing->proximity) {
            'same' => ['Same area', 'tag-good'],
            'adjacent', 'nearby' => ['Nearby area', 'tag-mid'],
            default => ['Other area', ''],
        };

        $priceTag = match ($priceRelation) {
            'similar' => ['Similar price', 'tag-good'],
            'lower' => ['Cheaper', 'tag-good'],
            default => ['Higher price', 'tag-mid'],
        };
    }
@endphp
<a href="{{ $listing->publicUrl(request('src')) }}" class="card {{ ($big ?? false) ? 'card-big' : '' }}">
    <div class="card-photo">
        @if($cover)
            <img src="{{ \App\Support\Media::url($cover->path) }}" alt="Room {{ $listing->code }}" loading="lazy" decoding="async">
        @else
            <div class="card-ph" aria-hidden="true">
                <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M3 11.5 12 4l9 7.5"/><path d="M5 10v10h14V10"/><path d="M10 20v-6h4v6"/></svg>
                <span>Photos coming soon</span>
            </div>
        @endif
        <span class="badge-code">{{ $listing->code }}</span>
        @if($badge)<span class="badge-promo">{{ $badge }}</span>@endif
    </div>
    <div class="card-body">
        <div class="card-row">
            <strong>{{ $listing->area?->name }}</strong>
            @if($nearby && ! $showReason)<span class="tag">Nearby area</span>@endif
        </div>
        @if($showReason)
            <div class="card-reasons">
                <span class="tag {{ $areaTag[1] }}">{{ $areaTag[0] }}</span>
                <span class="tag {{ $priceTag[1] }}">{{ $priceTag[0] }}</span>
            </div>
        @endif
        <div class="muted">{{ $listing->offerLabel() }} · Suitable for {{ strtolower($listing->genderLabel()) }}</div>
        <div class="price">{{ $listing->priceLabel() }} <span class="term">{{ $listing->termLabel() }}</span></div>
        <div class="muted small">Open to: {{ $listing->openToLabel() }}</div>
        <div class="muted small">{{ $listing->availableLabel() }}@if($listing->checkedLabel()) · {{ $listing->checkedLabel() }}@endif</div>
    </div>
</a>