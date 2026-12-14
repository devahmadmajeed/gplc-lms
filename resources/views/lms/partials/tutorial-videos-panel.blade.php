@php
    $videos = $tutorialVideos ?? ($lmsTutorialVideos ?? []);
@endphp
@if (count($videos) > 0)
    <div
        class="border-t border-violet-200/80 bg-violet-50/30"
        x-data="{ active: null }"
    >
        <div class="border-b border-violet-200/60 px-5 py-3">
            <h3 class="text-xs font-bold uppercase tracking-wider text-violet-900">Tutorial Videos</h3>
            <p class="text-xs text-violet-800/70">Institute guides from your admin</p>
        </div>
        <ul class="max-h-56 divide-y divide-violet-200/50 overflow-y-auto p-3">
            @foreach ($videos as $index => $video)
                <li>
                    <button
                        type="button"
                        @click="active = active === {{ $index }} ? null : {{ $index }}"
                        class="flex w-full gap-3 rounded-xl p-2 text-left transition hover:bg-white/80"
                    >
                        <span class="relative block h-16 w-28 shrink-0 overflow-hidden rounded-lg border border-border bg-black">
                            <img
                                src="{{ $video['thumbnail_url'] }}"
                                alt=""
                                class="h-full w-full object-cover"
                                loading="lazy"
                            />
                            <span class="absolute inset-0 flex items-center justify-center bg-black/25">
                                <span class="flex h-8 w-8 items-center justify-center rounded-full bg-white/90 text-violet-700 shadow">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>
                                </span>
                            </span>
                        </span>
                        <span class="min-w-0 flex-1 py-0.5">
                            <span class="line-clamp-2 text-sm font-semibold text-ink">{{ $video['title'] }}</span>
                            <span class="mt-1 block text-xs text-ink-muted">YouTube</span>
                        </span>
                    </button>
                    <div
                        x-show="active === {{ $index }}"
                        x-cloak
                        class="px-2 pb-3"
                    >
                        <div class="overflow-hidden rounded-xl border border-border bg-black">
                            <div class="relative aspect-video w-full">
                                <iframe
                                    class="absolute inset-0 h-full w-full"
                                    src="{{ $video['embed_url'] }}"
                                    title="{{ $video['title'] }}"
                                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                                    allowfullscreen
                                    referrerpolicy="strict-origin-when-cross-origin"
                                ></iframe>
                            </div>
                        </div>
                    </div>
                </li>
            @endforeach
        </ul>
    </div>
@endif