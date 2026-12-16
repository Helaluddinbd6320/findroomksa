{{-- @if(\Illuminate\Support\Facades\Route::has('requests.store'))
    <section class="notify">
        <h3>Didn't find the right one?</h3>
        <p class="muted">Leave your WhatsApp number and we'll send you new rooms that match these filters.</p>
        <form method="POST" action="{{ route('requests.store') }}">
            @csrf
            @foreach(['nearby', 'max', 'term', 'offer', 'for', 'country', 'src'] as $key)
                @if(is_string(request($key)) && request($key) !== '')
                    <input type="hidden" name="{{ $key }}" value="{{ request($key) }}">
                @endif
            @endforeach
            @foreach(array_filter((array) request('area', []), 'is_string') as $slug)
                <input type="hidden" name="area[]" value="{{ $slug }}">
            @endforeach
            <input class="input" type="tel" name="whatsapp" inputmode="tel" placeholder="WhatsApp number" required>
            <button class="btn btn-primary" type="submit">Notify me</button>
            <p class="muted small">We use your number only to send matching rooms.</p>
        </form>
    </section>
@endif --}}

@include('public.partials.notify-card', ['criteria' => $criteria])