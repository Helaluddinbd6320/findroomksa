@extends('layouts.site')

@section('title', 'Room '.$listing->code.' · '.config('site.name'))

@push('meta')
    <meta name="robots" content="noindex">
@endpush

@section('content')
    <section class="block empty">
        <span class="badge-code-inline">{{ $listing->code }}</span>
        <h1>This room is no longer available</h1>
        <p class="muted">Here are some similar rooms that are available now.</p>
    </section>

    @if($similar->isNotEmpty())
        <div class="cards">
            @foreach($similar as $item)
                @include('partials.listing-card', ['listing' => $item])
            @endforeach
        </div>
    @endif

    <p class="center"><a class="btn btn-primary" href="{{ route('rooms.index') }}">Search rooms</a></p>
@endsection