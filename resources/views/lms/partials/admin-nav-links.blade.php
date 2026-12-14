@foreach ($items as $item)
    @if (in_array($item['route'] ?? '', ['fees.receipts', 'fees.receipts.history'], true) && ! config('lms.show_receipts_in_admin_nav', true))
        @continue
    @endif
    @if (($item['type'] ?? '') === 'group')
        @php
            $groupOpen = $navGroupIsOpen($item);
        @endphp
        <li>
            <details class="admin-nav-subsection" @if ($groupOpen) open @endif>
                <summary class="flex cursor-pointer list-none items-center justify-between gap-2 rounded-lg py-2 pl-2 pr-2 text-[12px] font-semibold uppercase tracking-wide text-ink-muted transition duration-150 ease-out hover:bg-surface-muted hover:text-ink [&::-webkit-details-marker]:hidden">
                    <span class="truncate">{{ $item['label'] }}</span>
                    <x-icons name="chevron-down" class="admin-nav-subsection-chevron h-3.5 w-3.5 shrink-0 transition-transform duration-200" />
                </summary>
                <ul class="ml-1.5 space-y-0.5 border-l border-border/70 py-1 pl-2.5">
                    @include('lms.partials.admin-nav-links', ['items' => $item['items'] ?? []])
                </ul>
            </details>
        </li>
    @else
        @php
            $active = $navItemIsActive($item);
            $opensNewTab = $navItemOpensNewTab($item);
        @endphp
        <li>
            <a
                href="{{ $navItemHref($item) }}"
                @if ($opensNewTab) target="_blank" rel="noopener noreferrer" @endif
                @class([
                    'group flex items-center gap-2.5 rounded-lg py-2 pl-2 pr-2 text-[13px] transition duration-150 ease-out',
                    'nav-pill-active' => $active,
                    'text-ink-muted hover:bg-surface-muted hover:text-ink' => ! $active,
                ])
            >
                <x-icons :name="$item['icon']" @class(['h-4 w-4 shrink-0', 'text-accent' => $active, 'text-ink-muted group-hover:text-ink' => ! $active]) />
                <span class="truncate leading-tight">{{ $item['label'] }}</span>
            </a>
        </li>
    @endif
@endforeach
