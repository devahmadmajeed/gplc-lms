@php
    use App\Support\InstituteBranding;
    use App\Support\YoutubeVideo;

    $featuredVideoId = InstituteBranding::dashboardYoutubeVideoId();
    $featuredEmbedUrl = InstituteBranding::dashboardYoutubeEmbedUrl();
    $fallbackVideoUrl = InstituteBranding::dashboardVideoUrl();
    $allTutorials = $tutorialVideos ?? ($lmsTutorialVideos ?? []);
    $hasFeaturedYoutube = filled($featuredVideoId) && filled($featuredEmbedUrl);
    $hasFallbackFile = filled($fallbackVideoUrl);

    $tutorialSlides = collect($allTutorials)
        ->filter(fn (array $v) => ! $hasFeaturedYoutube || ($v['video_id'] ?? '') !== $featuredVideoId)
        ->values()
        ->all();

    $featuredThumbnail = $hasFeaturedYoutube
        ? YoutubeVideo::thumbnailUrl((string) $featuredVideoId)
        : null;

    $firstTutorial = $tutorialSlides[0] ?? null;
    $initialPlayerSrc = $featuredEmbedUrl;
    if ($initialPlayerSrc === null && $firstTutorial !== null) {
        $initialPlayerSrc = YoutubeVideo::embedUrl((string) $firstTutorial['video_id'], ['autoplay' => 1, 'mute' => 1]);
    }

    $initialVideoId = $hasFeaturedYoutube
        ? $featuredVideoId
        : ($firstTutorial['video_id'] ?? null);
@endphp

<div
    class="flex min-h-[28rem] flex-col"
    x-data="{
        featuredId: @js($featuredVideoId),
        featuredEmbed: @js($featuredEmbedUrl),
        hasFallbackFile: @js($hasFallbackFile),
        fallbackUrl: @js($fallbackVideoUrl),
        tutorials: @js($tutorialSlides),
        activeId: @js($initialVideoId),
        playerSrc: @js($initialPlayerSrc),
        tutorialEmbed(id) {
            const t = this.tutorials.find(v => v.video_id === id);
            if (!t) return null;
            const base = t.embed_url;
            const sep = base.includes('?') ? '&' : '?';
            return base + sep + 'autoplay=1';
        },
        playFeatured() {
            if (!this.featuredEmbed) return;
            this.activeId = this.featuredId;
            this.playerSrc = this.featuredEmbed;
        },
        playTutorial(id) {
            const src = this.tutorialEmbed(id);
            if (!src) return;
            this.activeId = id;
            this.playerSrc = src;
        },
        isFeaturedActive() {
            return this.featuredId && this.activeId === this.featuredId;
        },
        activeTitle() {
            if (this.isFeaturedActive()) return 'Featured video';
            const t = this.tutorials.find(v => v.video_id === this.activeId);
            return t ? t.title : '';
        }
    }"
>
    <div class="relative w-full shrink-0 bg-black">
        <div class="relative aspect-video w-full min-h-[12rem] sm:min-h-[14rem]">
            @if ($initialPlayerSrc)
                <iframe
                    class="absolute inset-0 h-full w-full border-0"
                    src="{{ $initialPlayerSrc }}"
                    :src="playerSrc"
                    title="Featured video"
                    :title="activeTitle()"
                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                    allowfullscreen
                    referrerpolicy="strict-origin-when-cross-origin"
                ></iframe>
            @elseif ($hasFallbackFile)
                <video
                    class="absolute inset-0 h-full w-full object-cover"
                    src="{{ $fallbackVideoUrl }}"
                    controls
                    playsinline
                    autoplay
                    muted
                ></video>
            @else
                <div class="absolute inset-0 flex flex-col items-center justify-center gap-2 px-6 text-center text-white/80">
                    <x-icons name="presentation" class="h-10 w-10 text-white/50" />
                    <p class="text-sm font-medium">No video configured yet</p>
                    <p class="text-xs text-white/60">Add a featured YouTube link under System → Institute settings → General.</p>
                </div>
            @endif

            <div
                x-show="playerSrc && activeTitle()"
                x-cloak
                class="pointer-events-none absolute inset-x-0 top-0 bg-gradient-to-b from-black/75 to-transparent px-4 pb-6 pt-3"
            >
                <p
                    x-show="isFeaturedActive()"
                    x-cloak
                    class="text-xs font-bold uppercase tracking-wider text-white/70"
                >Featured</p>
                <p class="line-clamp-2 text-sm font-semibold text-white" x-text="activeTitle()"></p>
            </div>
        </div>
    </div>

    @if ($hasFeaturedYoutube || count($tutorialSlides) > 0)
        <div class="shrink-0 border-t border-violet-200/80 bg-violet-50/50 px-3 py-3">
            <p class="mb-2 px-1 text-[10px] font-bold uppercase tracking-wider text-violet-900/80">
                @if ($hasFeaturedYoutube && count($tutorialSlides) > 0)
                    Select a tutorial
                @elseif ($hasFeaturedYoutube)
                    Featured video
                @else
                    Tutorial videos
                @endif
            </p>
            <div
                class="flex snap-x snap-mandatory gap-3 overflow-x-auto pb-1 scroll-smooth"
                role="list"
                aria-label="Video thumbnails"
            >
                @if ($hasFeaturedYoutube)
                    <button
                        type="button"
                        role="listitem"
                        @click="playFeatured()"
                        class="group w-40 shrink-0 snap-start rounded-xl border-2 text-left transition focus:outline-none focus-visible:ring-2 focus-visible:ring-violet-500"
                        :class="isFeaturedActive() ? 'border-violet-600 ring-2 ring-violet-400/50' : 'border-violet-200/80 hover:border-violet-400'"
                    >
                        <span class="relative block aspect-video overflow-hidden rounded-lg bg-black">
                            <img
                                src="{{ $featuredThumbnail }}"
                                alt=""
                                class="h-full w-full object-cover"
                                loading="eager"
                            />
                            <span class="absolute inset-0 flex items-center justify-center bg-black/25">
                                <span class="flex h-8 w-8 items-center justify-center rounded-full bg-white/95 text-violet-700 shadow">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>
                                </span>
                            </span>
                            <span class="absolute left-1.5 top-1.5 rounded-md bg-violet-600 px-1.5 py-0.5 text-[9px] font-bold uppercase tracking-wide text-white">Featured</span>
                        </span>
                        <span class="mt-1.5 block px-0.5 text-[11px] font-semibold leading-snug text-ink">Featured video</span>
                    </button>
                @endif

                @foreach ($tutorialSlides as $video)
                    <button
                        type="button"
                        role="listitem"
                        @click="playTutorial(@js($video['video_id']))"
                        class="group w-40 shrink-0 snap-start rounded-xl border-2 text-left transition focus:outline-none focus-visible:ring-2 focus-visible:ring-violet-500"
                        :class="activeId === @js($video['video_id']) ? 'border-violet-600 ring-2 ring-violet-400/50' : 'border-violet-200/80 hover:border-violet-400'"
                    >
                        <span class="relative block aspect-video overflow-hidden rounded-lg bg-black">
                            <img
                                src="{{ $video['thumbnail_url'] }}"
                                alt=""
                                class="h-full w-full object-cover transition group-hover:scale-105"
                                loading="lazy"
                            />
                            <span class="absolute inset-0 flex items-center justify-center bg-black/20 group-hover:bg-black/35">
                                <span class="flex h-8 w-8 items-center justify-center rounded-full bg-white/90 text-violet-700 shadow">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>
                                </span>
                            </span>
                        </span>
                        <span class="mt-1.5 block line-clamp-2 px-0.5 text-[11px] font-semibold leading-snug text-ink">{{ $video['title'] }}</span>
                    </button>
                @endforeach
            </div>
        </div>
    @endif
</div>