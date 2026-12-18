@extends('layouts.site')

@php
    $title = $listing->publicTitle();
    $flat = $listing->flat;
    $status = $listing->rawValue('status');
    $offer = $listing->rawValue('offer_type');
    $bathroom = $listing->rawValue('bathroom_type');
    $ogDescription = trim($listing->offerLabel().' in '.$listing->area?->name.' · '.$listing->priceLabel().' · '.$listing->termLabel().' · Code '.$listing->code);
    $firstFilled = $gallery->search(fn ($g) => $g['photos']->isNotEmpty());
    $activeTab = $firstFilled !== false ? $firstFilled : ($videos->isNotEmpty() ? 'video' : 'room');

    $furnished = $listing->furnished === null ? null : ($listing->furnished ? 'Yes' : 'No');
    $facts = array_filter([
        'Area' => $listing->area?->name,
        'Term' => $listing->termLabel(),
        'Offered as' => $listing->offerLabel(),
        'Suitable for' => $listing->genderLabel(),
        'Open to' => $listing->openToLabel(),
        'Bedrooms' => $offer === 'whole_unit' ? $listing->bedrooms : null,
        'Beds available' => $offer === 'bed_space' ? $listing->beds_available : null,
        'Furnished' => $furnished,
        'Electricity' => $listing->billingLabel('electricity'),
        'Water' => $listing->billingLabel('water'),
        'Deposit' => $listing->deposit === null ? null : ($listing->deposit > 0 ? number_format($listing->deposit).' SAR' : 'No deposit'),
        'Available from' => $listing->availableLabel(),
    ], fn ($v) => $v !== null && $v !== '');
@endphp

@section('title', $title.' · '.config('site.name'))
@section('description', $ogDescription)

@push('meta')
    <link rel="canonical" href="{{ route('listings.show', $listing->code) }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ config('site.name') }}">
    <meta property="og:title" content="{{ $title }} · {{ $listing->priceLabel() }}">
    <meta property="og:description" content="{{ $ogDescription }}">
    <meta property="og:url" content="{{ route('listings.show', $listing->code) }}">
    @if($ogImage)
        <meta property="og:image" content="{{ $ogImage }}">
        <meta name="twitter:card" content="summary_large_image">
    @endif
@endpush

@section('content')
    <div class="detail">
        {{-- Gallery --}}
        <section class="g-gallery">
            <div class="tabs" role="tablist">
                @foreach($gallery as $key => $g)
                    <button type="button" role="tab" class="tab {{ $activeTab === $key ? 'is-active' : '' }}" data-tab="{{ $key }}">
                        {{ $g['label'] }} <span class="count">{{ $g['photos']->count() }}</span>
                    </button>
                @endforeach
                @if($videos->isNotEmpty())
                    <button type="button" role="tab" class="tab {{ $activeTab === 'video' ? 'is-active' : '' }}" data-tab="video">
                        Video <span class="count">{{ $videos->count() }}</span>
                    </button>
                @endif
            </div>

            @foreach($gallery as $key => $g)
                <div class="panel" data-panel="{{ $key }}" @if($activeTab !== $key) hidden @endif>
                    @if($g['photos']->isEmpty())
                        <div class="ph-empty">No photos yet</div>
                    @else
                        <div class="strip">
                            @foreach($g['photos'] as $photo)
                                <button type="button" class="ph" data-full="{{ \App\Support\Media::url($photo->path) }}">
                                    <img src="{{ \App\Support\Media::url($photo->path) }}" alt="{{ $g['label'] }} photo {{ $loop->iteration }}" loading="{{ $loop->first && $activeTab === $key ? 'eager' : 'lazy' }}">
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endforeach

            @if($videos->isNotEmpty())
                <div class="panel" data-panel="video" @if($activeTab !== 'video') hidden @endif>
                    @foreach($videos as $video)
                        @include('rooms.video.'.\App\Support\Raw::of($video->provider), ['video' => $video])
                    @endforeach
                </div>
            @endif
        </section>

        {{-- Summary card (sticky on desktop) --}}
        <aside class="g-summary">
            <div class="summary-card">
                <div class="badges">
                    <span class="badge-code-inline">{{ $listing->code }}</span>
                    <span class="badge-status">{{ $status === 'reserved' ? 'Reserved' : 'Available' }}</span>
                    @if($listing->checkedLabel())<span class="muted small">{{ $listing->checkedLabel() }}</span>@endif
                </div>
                <h1>{{ $title }}</h1>
                <p class="price price-lg">{{ $listing->priceLabel() }} <span class="term">{{ $listing->termLabel() }}</span></p>

                @if(config('site.whatsapp'))
                    <a class="btn btn-primary btn-block cta-inline" href="{{ $whatsappUrl }}" target="_blank" rel="noopener nofollow">Message us on WhatsApp · {{ $listing->code }}</a>
                @endif

                <p class="note">Like this room? Message us on WhatsApp with code {{ $listing->code }} and we'll share the details and arrange a viewing.</p>

                @if(session('report_sent'))
                    <p class="note note-ok">Thank you. We will check this room.</p>
                @endif

                <div class="actions">
                    <button type="button" class="btn btn-outline" data-share data-share-title="{{ $title }}" data-share-text="{{ $ogDescription }}" data-share-url="{{ $shareUrl }}">Share</button>
                    <button type="button" class="btn btn-outline" data-open-dialog="report-sheet">Report as rented</button>
                </div>
            </div>
        </aside>

        {{-- Details --}}
        <div class="g-details">
            <section>
                <h2>Room details</h2>
                <table class="facts">
                    @foreach($facts as $label => $value)
                        <tr><th>{{ $label }}</th><td>{{ $value }}</td></tr>
                    @endforeach
                </table>
                @if($listing->nationality_note)
                    <p class="note">{{ $listing->nationality_note }}</p>
                @endif
            </section>

            @if($flat)
                <section class="block">
                    <h2>The flat</h2>
                    @if($flat->rooms->isNotEmpty())
                        <div class="pills">
                            @foreach($flat->rooms as $r)
                                @php
                                    $isThis = $listing->room_id && (int) $listing->room_id === (int) $r->id;
                                @endphp
                                <span class="pill {{ $isThis ? 'pill-this' : '' }}">{{ $r->label }} · {{ $isThis ? 'This room' : ($r->is_occupied ? 'Occupied' : 'Vacant') }}</span>
                            @endforeach
                        </div>
                    @endif
                    <table class="facts">
                        @if($flat->total_rooms !== null)<tr><th>Rooms in flat</th><td>{{ $flat->total_rooms }}</td></tr>@endif
                        @if($flat->total_bathrooms !== null)<tr><th>Bathrooms in flat</th><td>{{ $flat->total_bathrooms }}</td></tr>@endif
                        @if($offer !== 'whole_unit' && $bathroom)
                            <tr><th>This room's bathroom</th><td>{{ $bathroom === 'attached' ? 'Attached' : 'Shared'.($listing->bathroom_shared_with ? ' with '.$listing->bathroom_shared_with : '') }}</td></tr>
                        @endif
                        @if($flat->kitchen_shared_with !== null)
                            <tr><th>Kitchen</th><td>{{ $flat->kitchen_shared_with > 0 ? 'Shared with '.$flat->kitchen_shared_with : 'Not shared' }}</td></tr>
                        @endif
                    </table>
                </section>
            @endif
        </div>
    </div>

    {{-- More rooms. Same/nearby area first; if none, similar price and type from other areas. Hidden when empty. --}}
    @if($similar->isNotEmpty())
        @php
            $includesNearby = $similar->contains(fn ($item) => in_array($item->proximity, ['adjacent', 'nearby'], true));
            $areaName = $listing->area?->name;
        @endphp
        <section class="related">
            @if(($similarKind ?? 'area') === 'attributes')
                <h2>Similar rooms in other areas</h2>
                <p class="muted small">Same type of room, closest prices first.</p>
            @else
                <h2>
                    @if($areaName)
                        More rooms {{ $includesNearby ? 'in and near' : 'in' }} {{ $areaName }}
                    @else
                        More rooms
                    @endif
                </h2>
            @endif
            <div class="cards">
                @foreach($similar as $item)
                    @include('partials.listing-card', ['listing' => $item])
                @endforeach
            </div>
        </section>
    @endif

    {{-- Sticky WhatsApp bar (mobile only) --}}
    @if(config('site.whatsapp'))
        <div class="sticky-cta">
            <a class="btn btn-primary btn-block" href="{{ $whatsappUrl }}" target="_blank" rel="noopener nofollow">Message us on WhatsApp · {{ $listing->code }}</a>
        </div>
    @endif

    {{-- Share fallback --}}
    <dialog id="share-sheet" class="sheet">
        <div class="sheet-head"><strong>Share this room</strong><button type="button" class="icon-btn" data-close-dialog aria-label="Close">✕</button></div>
        <div class="share-list">
            <a class="btn btn-outline" target="_blank" rel="noopener" href="https://wa.me/?text={{ rawurlencode($title.' '.$shareUrl) }}">WhatsApp</a>
            <a class="btn btn-outline" target="_blank" rel="noopener" href="https://www.facebook.com/sharer/sharer.php?u={{ rawurlencode($shareUrl) }}">Facebook</a>
            <button type="button" class="btn btn-outline" data-copy="{{ $shareUrl }}">Copy link</button>
        </div>
    </dialog>

    {{-- Report sheet --}}
    <dialog id="report-sheet" class="sheet">
        <div class="sheet-head"><strong>Report this room</strong><button type="button" class="icon-btn" data-close-dialog aria-label="Close">✕</button></div>
        <form method="POST" action="{{ route('listings.report', $listing->code) }}">
            @csrf
            @foreach(\App\Support\Labels::REPORT_REASONS as $value => $label)
                <label class="radio"><input type="radio" name="reason" value="{{ $value }}" @checked($loop->first) required> <span>{{ $label }}</span></label>
            @endforeach
            <label class="field-label" for="report-note">Note (optional)</label>
            <textarea id="report-note" name="note" class="input" rows="3" maxlength="500"></textarea>
            <button type="submit" class="btn btn-primary">Send report</button>
        </form>
    </dialog>

    {{-- Lightbox --}}
    <div id="lightbox" class="lightbox" hidden>
        <button type="button" class="lb-close" data-lb-close aria-label="Close">✕</button>
        <button type="button" class="lb-nav lb-prev" data-lb-prev aria-label="Previous">‹</button>
        <img alt="" data-lb-img>
        <button type="button" class="lb-nav lb-next" data-lb-next aria-label="Next">›</button>
        <span class="lb-count" data-lb-count></span>
    </div>
@endsection