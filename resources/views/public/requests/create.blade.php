{{-- @extends('layouts.public') --}}
@extends('layouts.site')

@section('content')
@include('public.partials.request-styles')

<div class="rq-page">
    <h1>Tell us what you need</h1>
    <p class="rq-muted">We will send matching rooms to your WhatsApp.</p>

    <div class="rq-card">
        @if ($errors->any())
            <div class="rq-error" style="margin-bottom:12px">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('requests.store') }}" class="rq-form" style="margin-top:0">
            @csrf
            <input type="hidden" name="src" value="{{ request('src', old('src')) }}">

            <div>
                <label class="rq-label" for="area_ids">Areas</label>
                <select id="area_ids" name="area_ids[]" multiple placeholder="Search areas…" required>
                    @foreach ($areas as $area)
                        <option value="{{ $area->id }}" @selected(in_array($area->id, old('area_ids', [])))>{{ $area->name }}</option>
                    @endforeach
                </select>
            </div>

            <label class="rq-check">
                <input type="hidden" name="include_nearby" value="0">
                <input type="checkbox" name="include_nearby" value="1" @checked(old('include_nearby'))>
                <span>Include nearby areas</span>
            </label>

            <div>
                <label class="rq-label" for="max_budget">Maximum budget (SAR)</label>
                <input class="rq-input" id="max_budget" type="number" name="max_budget" min="1" required value="{{ old('max_budget') }}" placeholder="e.g. 1500">
            </div>

            <div>
                <label class="rq-label" for="term">Term</label>
                <select class="rq-input" id="term" name="term">
                    <option value="">Any</option>
                    <option value="monthly" @selected(old('term') === 'monthly')>Monthly</option>
                    <option value="six_months" @selected(old('term') === 'six_months')>6 months</option>
                    <option value="yearly" @selected(old('term') === 'yearly')>Yearly</option>
                </select>
            </div>

            <div>
                <label class="rq-label" for="offer_type">I am looking for</label>
                <select class="rq-input" id="offer_type" name="offer_type">
                    <option value="">Any</option>
                    <option value="bed_space" @selected(old('offer_type') === 'bed_space')>Bed space</option>
                    <option value="private_room" @selected(old('offer_type') === 'private_room')>Room</option>
                    <option value="whole_unit" @selected(old('offer_type') === 'whole_unit')>Whole flat</option>
                </select>
            </div>

            <div>
                <label class="rq-label" for="gender">Suitable for</label>
                <select class="rq-input" id="gender" name="gender" required>
                    <option value="male" @selected(old('gender') === 'male')>Male</option>
                    <option value="female" @selected(old('gender') === 'female')>Female</option>
                    <option value="family" @selected(old('gender') === 'family')>Family</option>
                </select>
            </div>

            <div>
                <label class="rq-label" for="people_count">How many people</label>
                <input class="rq-input" id="people_count" type="number" name="people_count" min="1" max="10" value="{{ old('people_count', 1) }}">
            </div>

            <div>
                <label class="rq-label" for="country_id">Nationality (optional)</label>
                <select class="rq-input" id="country_id" name="country_id">
                    <option value="">Not specified</option>
                    @foreach ($countries as $country)
                        <option value="{{ $country->id }}" @selected((int) old('country_id') === $country->id)>{{ $country->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="rq-label" for="move_in_date">Move-in date (optional)</label>
                <input class="rq-input" id="move_in_date" type="date" name="move_in_date" value="{{ old('move_in_date') }}">
            </div>

            <div>
                <label class="rq-label" for="name">Name (optional)</label>
                <input class="rq-input" id="name" type="text" name="name" maxlength="80" value="{{ old('name') }}">
            </div>

            <div>
                <label class="rq-label" for="whatsapp">WhatsApp number</label>
                <input class="rq-input" id="whatsapp" type="tel" name="whatsapp" required value="{{ old('whatsapp') }}" placeholder="05xxxxxxxx" autocomplete="tel">
            </div>

            <button class="rq-btn" type="submit">Notify me</button>
            <p class="rq-note">We use your number only to send matching rooms.</p>
        </form>
    </div>
</div>

<link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
<script>new TomSelect('#area_ids', {plugins: ['remove_button'], maxItems: 10});</script>
@endsection