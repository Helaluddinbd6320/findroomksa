@php($id = \App\Support\YouTube::id($video->url))
@if($id)
    <div class="video" data-video data-embed="https://www.youtube-nocookie.com/embed/{{ $id }}?autoplay=1&rel=0">
        <button type="button" class="video-play" aria-label="Play video">
            <img src="https://i.ytimg.com/vi/{{ $id }}/hqdefault.jpg" alt="Video thumbnail" loading="lazy">
            <span class="play">▶</span>
        </button>
    </div>
@endif