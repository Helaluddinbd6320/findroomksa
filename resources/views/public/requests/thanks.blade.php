@extends('layouts.site')

@section('content')
@include('public.partials.request-styles')

<div class="rq-page rq-center">
    <div class="rq-card">
        <h1>Thank you!</h1>
        <p class="rq-muted">We will send matching rooms to your WhatsApp as soon as they are available.</p>
        <a href="{{ url('/rooms') }}" class="rq-btn rq-link-btn">See rooms now</a>
    </div>
</div>
@endsection