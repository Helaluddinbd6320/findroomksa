@extends('layouts.site')

@section('title', $title.' · '.config('site.name'))

@section('content')
    <div class="results-layout">
        <aside class="filters-side">
            <h2>Filters</h2>
            <x-search-form idp="side" />
        </aside>

        <div class="results-main">
            <section class="block" style="margin-top:0">
                <h1>{{ $title }}</h1>

                <div class="chips">
                    @foreach($chips as $chip)
                        <span class="chip">{{ $chip }}</span>
                    @endforeach
                    <button type="button" class="btn btn-outline btn-small" data-open-dialog="filters-sheet">Edit filters</button>
                </div>

                <p class="muted">
                    {{ $listings->total() }} {{ \Illuminate\Support\Str::plural('room', $listings->total()) }} found
                    @if($nearbyCount > 0) · {{ $nearbyCount }} in nearby areas @endif
                </p>
            </section>

            @if($listings->total() === 0)
                <section class="block empty">
                    <h2>No rooms match right now</h2>
                    <p class="muted">Try raising the budget or including nearby areas.</p>
                </section>
                @include('partials.notify-card')
            @else
                <div class="cards" data-cards>
                    @foreach($listings as $listing)
                        @include('partials.listing-card', ['listing' => $listing])
                    @endforeach
                </div>

                @if($listings->hasMorePages())
                    <p class="center"><a class="btn btn-outline" href="{{ $listings->nextPageUrl() }}" data-load-more>Load more</a></p>
                @endif

                @include('partials.notify-card')
            @endif
        </div>
    </div>

    <dialog id="filters-sheet" class="sheet">
        <div class="sheet-head">
            <strong>Edit filters</strong>
            <button type="button" class="icon-btn" data-close-dialog aria-label="Close">✕</button>
        </div>
        <x-search-form idp="sheet" />
    </dialog>
@endsection