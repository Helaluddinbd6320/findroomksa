@extends('layouts.site')

@section('content')
    <section class="hero">
        <div class="hero-text">
            <h1>Find a room in Riyadh within your budget</h1>
            <p class="muted">Choose your area and budget to see available rooms right now.</p>
            @isset($availableCount)
                @if($availableCount > 0)
                    <p class="hero-stat">{{ $availableCount }} {{ \Illuminate\Support\Str::plural('room', $availableCount) }} available now</p>
                @endif
            @endisset
            <ul class="hero-points">
                <li>Rooms checked regularly</li>
                <li>Real photos with room code</li>
                <li>Message us on WhatsApp to arrange a viewing</li>
            </ul>
        </div>
        <x-search-form idp="home" :wide="true" />
    </section>

    @if($featured->isNotEmpty())
        <section class="block">
            <h2>Featured rooms</h2>
            <div class="cards">
                @foreach($featured as $listing)
                    @include('partials.listing-card', ['listing' => $listing, 'big' => true])
                @endforeach
            </div>
        </section>
    @endif

    <section class="block">
        <h2>New vacant rooms</h2>
        @if($latest->isEmpty())
            <p class="muted">No rooms are listed right now. Please check again soon.</p>
        @else
            <div class="cards">
                @foreach($latest as $listing)
                    @include('partials.listing-card', ['listing' => $listing])
                @endforeach
            </div>
            <p class="center"><a class="btn btn-outline" href="{{ route('rooms.index') }}">See all rooms</a></p>
        @endif
    </section>

    @if($listRoomUrl = \App\Support\ListRoomLink::url())
        <section class="block list-cta">
            <div>
                <h2>Have a room to rent out?</h2>
                <p class="muted">Message us on WhatsApp with a few photos and the details. We will add your room to the site.</p>
            </div>
            <a class="btn btn-primary" href="{{ $listRoomUrl }}" target="_blank" rel="noopener nofollow">Message us on WhatsApp</a>
        </section>
    @endif
@endsection