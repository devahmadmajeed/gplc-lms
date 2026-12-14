@php
    $announcementItems = ($portalAnnouncements ?? collect())->map(static function ($ann): array {
        return [
            'id' => (int) $ann->id,
            'title' => (string) $ann->title,
            'body' => filled($ann->body) ? (string) $ann->body : '',
            'link_url' => filled($ann->link_url) ? (string) $ann->link_url : '',
            'attachment_kind' => $ann->attachmentKind(),
            'attachment_url' => $ann->attachmentUrl(),
            'published_at' => $ann->published_at?->displayShortDate(),
        ];
    })->values()->all();
    $panelTitle = $panelTitle ?? 'Announcements';
    $panelSubtitle = $panelSubtitle ?? 'From your institute';
@endphp

<section
    id="student-announcements"
    class="scroll-mt-24 flex h-full min-h-0 flex-col"
    x-data="{
        items: @js($announcementItems),
        detailOpen: false,
        lightboxOpen: false,
        active: null,
        openDetail(id) {
            this.active = this.items.find((item) => item.id === id) ?? null;
            this.detailOpen = this.active !== null;
        },
        closeDetail() {
            this.detailOpen = false;
        },
        openLightbox() {
            if (!this.active?.attachment_url) {
                return;
            }
            this.lightboxOpen = true;
        },
        openLightboxFor(id) {
            this.active = this.items.find((item) => item.id === id) ?? null;
            if (this.active?.attachment_url) {
                this.lightboxOpen = true;
            }
        },
        closeLightbox() {
            this.lightboxOpen = false;
        },
        downloadName() {
            if (!this.active?.attachment_url) {
                return '';
            }
            const ext = this.active.attachment_kind === 'pdf' ? 'pdf' : 'jpg';
            const base = String(this.active.title || 'announcement')
                .trim()
                .replace(/[^\w\-]+/g, '_')
                .slice(0, 60) || 'announcement';
            return `${base}.${ext}`;
        },
        linkLabel(url) {
            try {
                const host = new URL(url).hostname.replace(/^www\./, '');
                return host || url;
            } catch {
                return url;
            }
        },
    }"
    @keydown.escape.window="lightboxOpen ? closeLightbox() : (detailOpen ? closeDetail() : null)"
>
    <div class="flex h-full min-h-[28rem] flex-col overflow-hidden rounded-2xl border border-amber-200/90 bg-gradient-to-b from-amber-50/90 to-surface shadow-card">
        <div class="flex shrink-0 items-center justify-between border-b border-amber-200/80 bg-amber-100/50 px-5 py-4">
            <div class="flex items-center gap-3">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-500 text-white shadow-md">
                    <x-icons name="bell" class="h-5 w-5 shrink-0 text-white" />
                </span>
                <div>
                    <h2 class="text-sm font-bold uppercase tracking-wider text-amber-900">{{ $panelTitle }}</h2>
                    <p class="text-xs text-amber-800/80">{{ $panelSubtitle }}</p>
                </div>
            </div>
        </div>

        <div class="min-h-[28rem] flex-1 space-y-3 overflow-y-auto p-5">
            @forelse ($portalAnnouncements as $ann)
                <article class="overflow-hidden rounded-xl border border-border bg-surface shadow-sm">
                    <div class="flex items-start justify-between gap-3 px-4 pt-3">
                        <p class="min-w-0 flex-1 truncate text-sm font-semibold text-ink">{{ $ann->title }}</p>
                        <button
                            type="button"
                            class="shrink-0 rounded-lg border border-accent/30 bg-accent-soft px-2.5 py-1.5 text-xs font-semibold text-accent hover:bg-accent/10"
                            @click="openDetail({{ (int) $ann->id }})"
                        >
                            Open
                        </button>
                    </div>

                    @if ($ann->hasAttachment())
                        <button
                            type="button"
                            class="lms-announcement-list-preview mt-2 block w-full overflow-auto border-y border-amber-200/70 bg-amber-50/80 text-left"
                            @click="openLightboxFor({{ (int) $ann->id }})"
                            aria-label="Open attachment preview for {{ $ann->title }}"
                        >
                            @if ($ann->attachmentKind() === 'image')
                                <img
                                    src="{{ $ann->attachmentUrl() }}"
                                    alt=""
                                    class="block h-full w-full object-contain object-center"
                                >
                            @else
                                <iframe
                                    src="{{ $ann->attachmentUrl() }}"
                                    title="Preview of {{ $ann->title }}"
                                    class="pointer-events-none block h-[100px] w-full"
                                ></iframe>
                            @endif
                        </button>
                        <p class="px-4 pt-2 text-xs text-ink-muted">{{ $ann->attachmentKind() === 'pdf' ? 'PDF attached' : 'Image attached' }}</p>
                    @elseif (filled($ann->body))
                        <p class="px-4 pt-1 line-clamp-2 text-xs leading-relaxed text-ink-muted">{{ $ann->body }}</p>
                    @endif

                    @if ($ann->hasLink())
                        <div class="px-4 pt-2">
                            <a
                                href="{{ $ann->link_url }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex max-w-full items-center gap-1.5 break-all rounded-lg border border-accent/25 bg-accent-soft/70 px-2.5 py-1.5 text-xs font-semibold text-accent hover:bg-accent/10 hover:text-accent-hover"
                            >
                                <span class="truncate">{{ parse_url($ann->link_url, PHP_URL_HOST) ?: $ann->link_url }}</span>
                                <span aria-hidden="true">↗</span>
                            </a>
                        </div>
                    @endif

                    @if ($ann->published_at)
                        <p class="px-4 pb-3 pt-1 text-[10px] font-semibold uppercase tracking-wide text-amber-800/80">{{ $ann->published_at->displayShortDate() }}</p>
                    @else
                        <div class="pb-1"></div>
                    @endif
                </article>
            @empty
                <p class="py-12 text-center text-sm text-ink-muted">No {{ strtolower($panelTitle) }} right now. Check back later.</p>
            @endforelse
        </div>
    </div>

    <div
        x-show="detailOpen"
        x-cloak
        class="lms-announcement-overlay fixed inset-0 flex items-center justify-center bg-ink/50 p-4 sm:p-6"
        @click.self="closeDetail()"
    >
        <div
            class="lms-announcement-modal flex w-full max-w-md flex-col overflow-hidden rounded-2xl border border-border bg-surface shadow-2xl"
            role="dialog"
            aria-modal="true"
            aria-labelledby="student-announcement-title"
            @click.stop
        >
            <div class="flex shrink-0 items-center justify-end border-b border-border px-4 py-2.5">
                <button type="button" class="rounded-lg px-2 py-1 text-sm font-semibold text-ink-muted hover:bg-surface-muted hover:text-ink" @click="closeDetail()">Close</button>
            </div>

            <div class="lms-announcement-modal-body min-h-0 flex-1 overflow-y-auto">
                <div x-show="active?.attachment_url" class="border-b border-amber-200/80 bg-amber-50/90 px-4 py-3">
                    <div class="lms-announcement-attachment-preview w-full overflow-auto rounded-lg border border-amber-200/70 bg-white">
                        <img
                            x-show="active?.attachment_kind === 'image'"
                            :src="active?.attachment_url"
                            alt=""
                            class="block h-auto min-h-full w-full object-contain"
                        >
                        <iframe
                            x-show="active?.attachment_kind === 'pdf'"
                            :src="active?.attachment_url"
                            title="Announcement attachment preview"
                            class="block h-[100px] w-full"
                        ></iframe>
                    </div>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <button
                            type="button"
                            class="inline-flex flex-1 items-center justify-center rounded-lg bg-accent px-3 py-2 text-xs font-semibold text-white shadow-sm hover:bg-accent-hover"
                            @click="openLightbox()"
                        >
                            Open file
                        </button>
                        <a
                            :href="active?.attachment_url"
                            :download="downloadName()"
                            target="_blank"
                            rel="noopener"
                            class="inline-flex flex-1 items-center justify-center rounded-lg border border-border bg-surface px-3 py-2 text-xs font-semibold text-ink hover:bg-surface-muted"
                        >
                            Download
                        </a>
                    </div>
                </div>

                <div class="px-4 py-3">
                    <h3 id="student-announcement-title" class="text-base font-semibold text-ink" x-text="active?.title"></h3>
                    <p class="mt-0.5 text-[10px] font-semibold uppercase tracking-wide text-ink-muted" x-show="active?.published_at" x-text="active?.published_at"></p>
                    <div
                        x-show="active?.body"
                        class="mt-3 whitespace-pre-wrap text-sm leading-relaxed text-ink-muted"
                        x-text="active?.body"
                    ></div>
                    <a
                        x-show="active?.link_url"
                        :href="active?.link_url"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="mt-4 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-accent px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-accent-hover"
                    >
                        <span>Open link</span>
                        <span class="truncate text-xs font-medium opacity-90" x-text="active?.link_url ? linkLabel(active.link_url) : ''"></span>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div
        x-show="lightboxOpen"
        x-cloak
        class="lms-announcement-overlay lms-announcement-overlay--top fixed inset-0 bg-ink/70"
        @click.self="closeLightbox()"
    >
        <div class="lms-announcement-lightbox flex h-full w-full flex-col overflow-hidden bg-surface shadow-2xl" @click.stop role="dialog" aria-modal="true">
            <div class="flex shrink-0 items-center justify-between gap-3 border-b border-border px-4 py-3 sm:px-5">
                <div class="min-w-0">
                    <p class="truncate text-base font-semibold text-ink" x-text="active?.title"></p>
                    <p class="text-xs text-ink-muted" x-text="active?.attachment_kind === 'pdf' ? 'PDF attachment' : 'Image attachment'"></p>
                </div>
                <div class="flex shrink-0 items-center gap-2">
                    <a
                        :href="active?.attachment_url"
                        :download="downloadName()"
                        target="_blank"
                        rel="noopener"
                        class="rounded-lg bg-accent px-3 py-2 text-xs font-semibold text-white hover:bg-accent-hover"
                    >
                        Download
                    </a>
                    <button type="button" class="rounded-lg border border-border px-3 py-2 text-xs font-semibold text-ink hover:bg-surface-muted" @click="closeLightbox()">Close</button>
                </div>
            </div>
            <div class="lms-announcement-lightbox-body min-h-0 flex-1 overflow-auto bg-white">
                <img
                    x-show="active?.attachment_kind === 'image'"
                    :src="active?.attachment_url"
                    alt=""
                    class="mx-auto block max-h-full w-full object-contain"
                >
                <iframe
                    x-show="active?.attachment_kind === 'pdf'"
                    :src="active?.attachment_url"
                    title="Announcement PDF"
                    class="block h-full w-full bg-white"
                ></iframe>
            </div>
        </div>
    </div>
</section>
