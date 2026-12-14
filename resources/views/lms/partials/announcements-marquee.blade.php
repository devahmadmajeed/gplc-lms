@if (($portalAnnouncements ?? collect())->isNotEmpty())
    <section id="teacher-announcements" class="scroll-mt-24 mb-6 overflow-hidden rounded-2xl border border-amber-200/90 bg-gradient-to-r from-amber-50 via-white to-amber-50 shadow-card">
        <div class="flex items-center gap-3 border-b border-amber-200/80 bg-amber-100/60 px-4 py-2.5 sm:px-5">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber-500 text-white shadow-sm">
                <x-icons name="bell" class="h-4 w-4 shrink-0 text-white" />
            </span>
            <div class="min-w-0">
                <p class="text-xs font-bold uppercase tracking-wider text-amber-900">Announcements</p>
            </div>
        </div>
        <div class="announcements-marquee-viewport relative overflow-hidden py-3">
            <div @class(['announcements-marquee-track flex w-max items-center gap-10 px-4', 'announcements-marquee-track--slow' => $slow ?? false])>
                @foreach ($portalAnnouncements as $ann)
                    <span class="inline-flex max-w-none shrink-0 items-center gap-2 text-sm text-ink">
                        <strong class="font-semibold text-amber-950">{{ $ann->title }}</strong>
                        <span class="text-ink-muted" aria-hidden="true">·</span>
                        <span class="text-ink-muted">{{ filled($ann->body) ? \Illuminate\Support\Str::limit(strip_tags((string) $ann->body), 120) : ($ann->hasAttachment() ? 'File attached' : ($ann->hasLink() ? 'Link attached' : '')) }}</span>
                        @if ($ann->hasLink())
                            <a href="{{ $ann->link_url }}" target="_blank" rel="noopener noreferrer" class="rounded-full bg-accent-soft px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-accent hover:bg-accent/10">Open link</a>
                        @endif
                        @if ($ann->published_at)
                            <span class="rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-amber-800">{{ $ann->published_at->displayShortDate() }}</span>
                        @endif
                    </span>
                @endforeach
                @foreach ($portalAnnouncements as $ann)
                    <span class="inline-flex max-w-none shrink-0 items-center gap-2 text-sm text-ink" aria-hidden="true">
                        <strong class="font-semibold text-amber-950">{{ $ann->title }}</strong>
                        <span class="text-ink-muted" aria-hidden="true">·</span>
                        <span class="text-ink-muted">{{ filled($ann->body) ? \Illuminate\Support\Str::limit(strip_tags((string) $ann->body), 120) : ($ann->hasAttachment() ? 'File attached' : ($ann->hasLink() ? 'Link attached' : '')) }}</span>
                        @if ($ann->hasLink())
                            <a href="{{ $ann->link_url }}" target="_blank" rel="noopener noreferrer" class="rounded-full bg-accent-soft px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-accent hover:bg-accent/10">Open link</a>
                        @endif
                        @if ($ann->published_at)
                            <span class="rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-amber-800">{{ $ann->published_at->displayShortDate() }}</span>
                        @endif
                    </span>
                @endforeach
            </div>
        </div>
    </section>
@endif
