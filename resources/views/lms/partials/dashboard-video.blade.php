@php
    $youtubeEmbedUrl = $dashboardYoutubeEmbedUrl ?? ($lmsDashboardYoutubeEmbedUrl ?? null);
    $videoUrl = $dashboardVideoUrl ?? ($lmsDashboardVideoUrl ?? null);
@endphp
@if ($youtubeEmbedUrl)
    <div class="mb-8 overflow-hidden rounded-2xl border border-border bg-black shadow-card">
        <div class="relative aspect-[21/9] w-full max-h-[min(42vh,420px)]">
            <iframe
                class="h-full w-full"
                src="{{ $youtubeEmbedUrl }}"
                title="Featured video"
                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                allowfullscreen
                referrerpolicy="strict-origin-when-cross-origin"
            ></iframe>
        </div>
    </div>
@elseif ($videoUrl)
    <div class="mb-8 overflow-hidden rounded-2xl border border-border bg-black shadow-card">
        <div class="relative aspect-[21/9] w-full max-h-[min(42vh,420px)]">
            <video
                class="h-full w-full object-cover"
                src="{{ $videoUrl }}"
                controls
                playsinline
                preload="metadata"
                @if ($dashboardVideoPosterUrl ?? null) poster="{{ $dashboardVideoPosterUrl }}" @endif
            >
                Your browser does not support video playback.
            </video>
        </div>
    </div>
@endif