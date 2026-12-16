@php($selected = array_filter((array) request('area', []), 'is_string'))
<form method="GET" action="{{ route('rooms.index') }}" class="search-form {{ $wide ? 'search-form--wide' : '' }}">
    @if(request()->filled('src') && is_string(request('src')))
        <input type="hidden" name="src" value="{{ request('src') }}">
    @endif

    <div class="sf-col">
        <label class="field-label">Area</label>
        <div class="ms" data-multiselect>
            <input type="search" class="input" placeholder="Search area…" data-ms-search autocomplete="off">
            <div class="ms-chips" data-ms-chips></div>
            <div class="ms-list" data-ms-list>
                @foreach($areas as $area)
                    <label class="ms-item" data-name="{{ strtolower($area->name.' '.(is_array($area->aliases) ? implode(' ', $area->aliases) : $area->aliases)) }}">
                        <input type="checkbox" name="area[]" value="{{ $area->slug }}" data-label="{{ $area->name }}" @checked(in_array($area->slug, $selected, true))>
                        <span>{{ $area->name }}</span>
                    </label>
                @endforeach
            </div>
        </div>

        <label class="toggle">
            <input type="checkbox" name="nearby" value="1" @checked(request()->boolean('nearby'))>
            <span>Include nearby areas</span>
        </label>
    </div>

    <div class="sf-col">
        <label class="field-label" for="{{ $idp }}-max">Maximum budget (SAR)</label>
        <input id="{{ $idp }}-max" class="input" type="number" name="max" inputmode="numeric" min="0" step="50" placeholder="e.g. 1500" value="{{ request('max') }}">

        <label class="field-label" for="{{ $idp }}-term">Term</label>
        <select id="{{ $idp }}-term" name="term" class="input">
            <option value="">Any</option>
            @foreach(\App\Support\Labels::TERM as $v => $l)
                <option value="{{ $v }}" @selected(request('term') === $v)>{{ $l }}</option>
            @endforeach
        </select>

        <label class="field-label" for="{{ $idp }}-offer">I am looking for</label>
        <select id="{{ $idp }}-offer" name="offer" class="input">
            <option value="">Any</option>
            @foreach(\App\Support\Labels::OFFER as $v => $l)
                <option value="{{ $v }}" @selected(request('offer') === $v)>{{ $l }}</option>
            @endforeach
        </select>

        <label class="field-label" for="{{ $idp }}-for">Suitable for</label>
        <select id="{{ $idp }}-for" name="for" class="input">
            <option value="">Any</option>
            @foreach(['male' => 'Male', 'female' => 'Female', 'family' => 'Family'] as $v => $l)
                <option value="{{ $v }}" @selected(request('for') === $v)>{{ $l }}</option>
            @endforeach
        </select>

        <label class="field-label" for="{{ $idp }}-country">Nationality (optional)</label>
        <select id="{{ $idp }}-country" name="country" class="input">
            <option value="">Not specified</option>
            @foreach($countries as $c)
                <option value="{{ \Illuminate\Support\Str::slug($c->name) }}" @selected(request('country') === \Illuminate\Support\Str::slug($c->name))>{{ $c->name }}</option>
            @endforeach
        </select>
    </div>

    <div class="sf-actions">
        <button type="submit" class="btn btn-primary">Search rooms</button>
        <p class="muted small center">No sign-up needed.</p>
    </div>
</form>