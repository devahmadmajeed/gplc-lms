@extends('layouts.app')
@section('title', 'Academic setup — '.config('app.name'))
@section('heading', 'Academic setup')
@section('container_class', 'max-w-[95rem]')
@section('content')
    @include('lms.partials.flash-alerts')
    @include('lms.partials.toolbar', [
        'title' => 'Years, levels & sections',
        'subtitle' => 'Manage academic years, semester levels, and class sections on one screen.',
        'primaryHref' => route('academic.subjects.index'),
        'primaryLabel' => 'Subjects',
        'showSearch' => false,
    ])

    @php
        $defaultYearId = (string) old('academic_year_id', $years->firstWhere('is_current')?->id ?? $years->first()?->id ?? '');
        $defaultLevelId = (string) old('academic_level_id', $levels->first()?->id ?? '');
        $sectionRows = old('sections');
        $initialSections = is_array($sectionRows) && $sectionRows !== []
            ? collect($sectionRows)->values()->map(fn ($r) => ['name' => is_array($r) ? (string) ($r['name'] ?? '') : ''])->all()
            : [['name' => 'Section A'], ['name' => 'Section B']];
    @endphp

    {{-- Years + Levels --}}
    <div class="mb-6 grid gap-5 lg:grid-cols-2">
        <section id="years" class="scroll-mt-24 overflow-hidden rounded-2xl border border-border bg-surface shadow-card">
            <div class="border-b border-border bg-surface-muted/50 px-5 py-3.5">
                <h3 class="text-lg font-semibold text-ink">Academic years</h3>
                <p class="mt-0.5 text-xs text-ink-muted">{{ $years->count() }} year{{ $years->count() === 1 ? '' : 's' }}</p>
            </div>
            <div class="space-y-4 p-4 sm:p-5">
                <form method="post" action="{{ route('academic.years.store') }}" class="space-y-3 rounded-xl border border-dashed border-border bg-surface-muted/20 p-3">
                    @csrf
                    <p class="text-[10px] font-semibold uppercase tracking-wider text-ink-muted">Add year</p>
                    <div class="grid gap-2 sm:grid-cols-2">
                        <label class="block sm:col-span-2">
                            <span class="mb-1 block text-[10px] font-semibold uppercase text-ink-muted">Title</span>
                            <input name="title" value="{{ old('title') }}" required maxlength="128" placeholder="e.g. 2025-2029" class="w-full rounded-xl border border-border px-3 py-2 text-sm">
                        </label>
                        <label class="block">
                            <span class="mb-1 block text-[10px] font-semibold uppercase text-ink-muted">Starts</span>
                            <input type="date" name="starts_on" value="{{ old('starts_on') }}" required class="w-full rounded-xl border border-border px-3 py-2 text-sm">
                        </label>
                        <label class="block">
                            <span class="mb-1 block text-[10px] font-semibold uppercase text-ink-muted">Ends</span>
                            <input type="date" name="ends_on" value="{{ old('ends_on') }}" required class="w-full rounded-xl border border-border px-3 py-2 text-sm">
                        </label>
                    </div>
                    <label class="flex items-center gap-2 text-sm">
                        <input type="hidden" name="is_current" value="0">
                        <input type="checkbox" name="is_current" value="1" class="rounded border-border text-accent" @checked(old('is_current'))>
                        Current year
                    </label>
                    <button type="submit" class="rounded-xl bg-accent px-4 py-2 text-sm font-semibold text-white">Save year</button>
                </form>

                <ul class="divide-y divide-border/80">
                    @forelse ($years as $year)
                        <li class="flex items-start justify-between gap-3 py-2.5">
                            <div class="min-w-0">
                                <p class="font-medium text-ink">
                                    {{ \App\Models\Batch::formatAcademicYearTitleForDisplay((string) $year->title) }}
                                    @if ($year->is_current)
                                        <span class="ml-1 inline-flex rounded-full bg-emerald-100 px-1.5 py-0.5 text-[10px] font-semibold uppercase text-emerald-800">Current</span>
                                    @endif
                                </p>
                                <p class="text-xs text-ink-muted">
                                    {{ optional($year->starts_on)->format('d M Y') ?? '—' }}
                                    →
                                    {{ optional($year->ends_on)->format('d M Y') ?? '—' }}
                                </p>
                            </div>
                            <div class="flex shrink-0 items-center gap-2">
                                <a href="{{ route('academic.years.edit', $year) }}" class="text-xs font-semibold text-accent">Edit</a>
                                <form method="post" action="{{ route('academic.years.destroy', $year) }}" onsubmit="return confirm('Delete this year?');">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-xs font-semibold text-red-700">Delete</button>
                                </form>
                            </div>
                        </li>
                    @empty
                        <li class="py-4 text-sm text-ink-muted">No years yet. Add one above.</li>
                    @endforelse
                </ul>
            </div>
        </section>

        <section id="levels" class="scroll-mt-24 overflow-hidden rounded-2xl border border-border bg-surface shadow-card">
            <div class="border-b border-border bg-surface-muted/50 px-5 py-3.5">
                <h3 class="text-lg font-semibold text-ink">Semester / levels</h3>
                <p class="mt-0.5 text-xs text-ink-muted">{{ $levels->count() }} level{{ $levels->count() === 1 ? '' : 's' }}</p>
            </div>
            <div class="space-y-4 p-4 sm:p-5">
                <form method="post" action="{{ route('academic.levels.store') }}" class="space-y-3 rounded-xl border border-dashed border-border bg-surface-muted/20 p-3">
                    @csrf
                    <p class="text-[10px] font-semibold uppercase tracking-wider text-ink-muted">Add level</p>
                    <div class="grid gap-2 sm:grid-cols-3">
                        <label class="block sm:col-span-2">
                            <span class="mb-1 block text-[10px] font-semibold uppercase text-ink-muted">Name</span>
                            <input name="name" value="{{ old('name') }}" required maxlength="128" placeholder="e.g. LLB Semester 3" class="w-full rounded-xl border border-border px-3 py-2 text-sm">
                        </label>
                        <label class="block">
                            <span class="mb-1 block text-[10px] font-semibold uppercase text-ink-muted">Sort</span>
                            <input type="number" name="sort_order" value="{{ old('sort_order', 0) }}" min="0" class="w-full rounded-xl border border-border px-3 py-2 text-sm">
                        </label>
                    </div>
                    <button type="submit" class="rounded-xl bg-accent px-4 py-2 text-sm font-semibold text-white">Save level</button>
                </form>

                <ul class="divide-y divide-border/80">
                    @forelse ($levels as $level)
                        <li class="flex items-start justify-between gap-3 py-2.5">
                            <div class="min-w-0">
                                <p class="font-medium text-ink">{{ $level->name }}</p>
                                <p class="text-xs text-ink-muted">Sort {{ $level->sort_order }}</p>
                            </div>
                            <div class="flex shrink-0 items-center gap-2">
                                <a href="{{ route('academic.levels.edit', $level) }}" class="text-xs font-semibold text-accent">Edit</a>
                                <form method="post" action="{{ route('academic.levels.destroy', $level) }}" onsubmit="return confirm('Delete this level?');">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-xs font-semibold text-red-700">Delete</button>
                                </form>
                            </div>
                        </li>
                    @empty
                        <li class="py-4 text-sm text-ink-muted">No levels yet. Add one above.</li>
                    @endforelse
                </ul>
            </div>
        </section>
    </div>

    {{-- Multi-section create --}}
    <section id="sections" class="mb-6 scroll-mt-24 overflow-hidden rounded-2xl border border-border bg-surface shadow-card">
        <div class="border-b border-border bg-surface-muted/50 px-5 py-3.5">
            <h3 class="text-lg font-semibold text-ink">Add sections</h3>
            <p class="mt-0.5 text-xs text-ink-muted">Create multiple sections for one year and one semester / level at once.</p>
        </div>
        <div class="p-4 sm:p-5">
            @if ($years->isEmpty() || $levels->isEmpty())
                <p class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-950">
                    Add at least one academic year and one semester / level above before creating sections.
                </p>
            @else
                <form
                    method="post"
                    action="{{ route('batches.bulk.store') }}"
                    class="space-y-5"
                    x-data="{
                        sections: @js($initialSections),
                        add() { this.sections.push({ name: '' }); },
                        remove(i) { if (this.sections.length > 1) this.sections.splice(i, 1); },
                    }"
                >
                    @csrf
                    <div class="grid gap-4 md:grid-cols-3">
                        <label class="block">
                            <span class="mb-1.5 block text-xs font-semibold uppercase text-ink-muted">Academic year</span>
                            <select name="academic_year_id" required class="w-full rounded-xl border border-border px-3 py-2.5 text-sm">
                                <option value="">Select year…</option>
                                @foreach ($years as $y)
                                    <option value="{{ $y->id }}" @selected($defaultYearId === (string) $y->id)>
                                        {{ \App\Models\Batch::formatAcademicYearTitleForDisplay((string) $y->title) }}
                                        @if ($y->is_current) (current) @endif
                                    </option>
                                @endforeach
                            </select>
                        </label>
                        <label class="block">
                            <span class="mb-1.5 block text-xs font-semibold uppercase text-ink-muted">Semester / level</span>
                            <select name="academic_level_id" required class="w-full rounded-xl border border-border px-3 py-2.5 text-sm">
                                <option value="">Select level…</option>
                                @foreach ($levels as $l)
                                    <option value="{{ $l->id }}" @selected($defaultLevelId === (string) $l->id)>{{ $l->name }}</option>
                                @endforeach
                            </select>
                        </label>
                        <fieldset>
                            <legend class="mb-1.5 block text-xs font-semibold uppercase text-ink-muted">Term</legend>
                            <div class="flex flex-wrap gap-3">
                                <label class="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-border px-3 py-2.5 text-sm has-[:checked]:border-accent has-[:checked]:ring-1 has-[:checked]:ring-accent">
                                    <input type="radio" name="semester_term" value="fall" class="text-accent" @checked(old('semester_term', 'fall') === 'fall') required>
                                    Fall
                                </label>
                                <label class="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-border px-3 py-2.5 text-sm has-[:checked]:border-accent has-[:checked]:ring-1 has-[:checked]:ring-accent">
                                    <input type="radio" name="semester_term" value="spring" class="text-accent" @checked(old('semester_term') === 'spring')>
                                    Spring
                                </label>
                            </div>
                        </fieldset>
                    </div>

                    <div class="space-y-2">
                        <p class="text-xs font-semibold uppercase tracking-wide text-ink-muted">Section names</p>
                        <template x-for="(row, index) in sections" :key="index">
                            <div class="flex items-center gap-2">
                                <input
                                    type="text"
                                    :name="'sections[' + index + '][name]'"
                                    x-model="row.name"
                                    required
                                    maxlength="128"
                                    class="w-full rounded-xl border border-border px-3 py-2.5 text-sm"
                                    :placeholder="'Section ' + String.fromCharCode(65 + index)"
                                >
                                <button
                                    type="button"
                                    class="shrink-0 text-xs font-semibold text-red-600 disabled:opacity-40"
                                    @click="remove(index)"
                                    :disabled="sections.length === 1"
                                >Remove</button>
                            </div>
                        </template>
                        <button
                            type="button"
                            @click="add()"
                            class="inline-flex items-center gap-1.5 text-sm font-semibold text-accent hover:text-accent-hover"
                        >
                            <x-icons name="plus" class="h-4 w-4" />
                            Add another section
                        </button>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        <label class="block">
                            <span class="mb-1 block text-[10px] font-semibold uppercase text-ink-muted">Max students (optional)</span>
                            <input type="number" name="max_students" value="{{ old('max_students') }}" min="1" class="w-full rounded-xl border border-border px-3 py-2 text-sm">
                        </label>
                        <label class="block">
                            <span class="mb-1 block text-[10px] font-semibold uppercase text-ink-muted">Semester start</span>
                            <input type="date" name="semester_starts_on" value="{{ old('semester_starts_on', now()->toDateString()) }}" class="w-full rounded-xl border border-border px-3 py-2 text-sm">
                        </label>
                        <label class="block">
                            <span class="mb-1 block text-[10px] font-semibold uppercase text-ink-muted">Mid-term</span>
                            <input type="date" name="semester_mid_term_on" value="{{ old('semester_mid_term_on', now()->toDateString()) }}" class="w-full rounded-xl border border-border px-3 py-2 text-sm">
                        </label>
                        <label class="block">
                            <span class="mb-1 block text-[10px] font-semibold uppercase text-ink-muted">Semester end</span>
                            <input type="date" name="semester_ends_on" value="{{ old('semester_ends_on', now()->toDateString()) }}" class="w-full rounded-xl border border-border px-3 py-2 text-sm">
                        </label>
                    </div>

                    <label class="flex items-center gap-2 text-sm">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1" class="rounded border-border text-accent" @checked(old('is_active', true))>
                        Active (shown in admission &amp; transfers)
                    </label>

                    <button type="submit" class="rounded-xl bg-accent px-5 py-2.5 text-sm font-semibold text-white">
                        Create sections
                    </button>
                </form>
            @endif
        </div>
    </section>

    {{-- Hierarchy: year blocks, semester inline in each row --}}
    <div class="mb-2 flex items-end justify-between gap-3">
        <div>
            <h3 class="text-lg font-semibold text-ink">All sections</h3>
            <p class="text-sm text-ink-muted">{{ $totalBatches }} section{{ $totalBatches === 1 ? '' : 's' }} · grouped by academic year</p>
        </div>
    </div>

    @forelse ($yearGroups as $yearGroup)
        <details
            class="group mb-5 overflow-hidden rounded-2xl border border-border bg-surface shadow-card"
            open
        >
            <summary class="flex cursor-pointer list-none items-center justify-between gap-4 border-b border-border bg-surface-muted/50 px-5 py-4 text-left transition hover:bg-surface-muted/80 [&::-webkit-details-marker]:hidden">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h3 class="text-lg font-semibold text-ink">{{ $yearGroup['title'] }}</h3>
                        @if ($yearGroup['is_current'])
                            <span class="inline-flex rounded-full bg-emerald-100 px-2 py-0.5 text-[11px] font-semibold uppercase tracking-wide text-emerald-800">Current</span>
                        @endif
                    </div>
                    <p class="mt-1 text-xs text-ink-muted">
                        {{ $yearGroup['batch_count'] }} section{{ $yearGroup['batch_count'] === 1 ? '' : 's' }}
                        · {{ $yearGroup['student_count'] }} active student{{ $yearGroup['student_count'] === 1 ? '' : 's' }}
                    </p>
                </div>
                <svg
                    class="h-5 w-5 shrink-0 text-ink-muted transition-transform group-open:rotate-180"
                    xmlns="http://www.w3.org/2000/svg"
                    fill="none"
                    viewBox="0 0 24 24"
                    stroke-width="1.5"
                    stroke="currentColor"
                    aria-hidden="true"
                >
                    <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                </svg>
            </summary>

            <div class="overflow-x-auto p-2 sm:p-4">
                <table class="w-full min-w-[720px] text-left text-sm">
                <thead class="border-b border-border text-xs font-semibold uppercase text-ink-muted">
                    <tr>
                            <th class="py-2.5 pr-3 pl-2">Semester / level</th>
                            <th class="py-2.5 pr-3">Term</th>
                            <th class="py-2.5 pr-3">Section</th>
                            <th class="py-2.5 pr-3">Active</th>
                            <th class="py-2.5 pr-3">Students</th>
                            <th class="py-2.5 pr-3">Semester dates</th>
                            <th class="py-2.5 pr-2 text-right">Actions</th>
                    </tr>
                </thead>
                    <tbody class="divide-y divide-border/70">
                        @foreach ($yearGroup['batches'] as $batch)
                            <tr>
                                <td class="py-2.5 pr-3 pl-2 font-medium text-ink">{{ $batch->programSemesterLabel() }}</td>
                                <td class="py-2.5 pr-3 text-ink-muted">{{ $batch->semesterTermLabel() ?? '—' }}</td>
                                <td class="py-2.5 pr-3 font-medium text-ink">{{ $batch->name }}</td>
                                <td class="py-2.5 pr-3">
                                    @if ($batch->is_active)
                                        <span class="text-emerald-700">Yes</span>
                                    @else
                                        <span class="text-ink-muted">No</span>
                                    @endif
                                </td>
                                <td class="py-2.5 pr-3 font-mono">{{ $batch->active_enrollments_count }}</td>
                                <td class="py-2.5 pr-3 text-xs">
                                @if ($batch->hasSemesterKeyDates())
                                    <span class="inline-flex rounded-full bg-accent-soft px-2 py-0.5 font-semibold text-accent">Set</span>
                                @else
                                    <span class="text-ink-muted">—</span>
                                @endif
                            </td>
                                <td class="py-2.5 pr-2 text-right">
                                <a href="{{ route('batches.edit', $batch) }}" class="font-semibold text-accent hover:text-accent-hover">Edit</a>
                                    <form method="post" action="{{ route('batches.destroy', $batch) }}" class="ml-3 inline" onsubmit="return confirm('Delete this batch?');">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-xs font-semibold text-red-700">Delete</button>
                                    </form>
                            </td>
                        </tr>
                        @endforeach
                </tbody>
            </table>
        </div>
        </details>
    @empty
        <x-lms.data-shell title="All sections">
            <p class="py-8 text-center text-sm text-ink-muted">No sections yet. Add a year and level, then create sections above.</p>
    </x-lms.data-shell>
    @endforelse
@endsection
