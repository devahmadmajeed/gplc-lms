@if ($sections === [])
    <p class="text-base text-ink-muted">No students match your search or section filter.</p>
@else
    <p class="mb-5 text-base text-ink-muted">
        {{ number_format($studentTotal) }} {{ Str::plural('student', $studentTotal) }}
        across {{ count($sections) }} {{ Str::plural('section', count($sections)) }}
    </p>

    <div class="space-y-8">
        @foreach ($sections as $section)
            <section class="rounded-xl border border-border bg-surface">
                <header class="border-b border-border bg-surface-muted/50 px-4 py-3.5 sm:px-5">
                    <h3 class="text-lg font-bold text-ink">{{ $section['label'] }}</h3>
                    <p class="mt-1 text-sm text-ink-muted">
                        {{ $section['students']->count() }} {{ Str::plural('student', $section['students']->count()) }}
                    </p>
                </header>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[640px] text-left text-base">
                        <thead>
                            <tr class="border-b border-border text-sm font-semibold uppercase tracking-wide text-ink-muted">
                                <th class="px-4 py-3 pr-3 w-12 sm:px-5">Sr</th>
                                <th class="px-4 py-3 pr-4 sm:px-5">Name</th>
                                <th class="px-4 py-3 pr-4 whitespace-nowrap sm:px-5">Roll no.</th>
                                <th class="px-4 py-3 pr-4 sm:px-5">Password</th>
                                <th class="px-4 py-3 text-right sm:px-5">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($section['students'] as $student)
                                @php
                                    $rollDisplay = \App\Support\StudentRoll::display($student->rosterEnrollment()?->roll_no);
                                    $lastSection = $student->rosterEnrollment()?->batch?->displayLabel();
                                @endphp
                                <tr class="border-b border-border/70 align-top last:border-b-0" x-data="{ editing: false, deleting: false }">
                                    <td class="px-4 py-3 pr-3 tabular-nums text-ink-muted sm:px-5">
                                        {{ $loop->iteration }}
                                    </td>
                                    <td class="px-4 py-3 pr-4 font-medium text-ink sm:px-5">
                                        <a href="{{ route('students.show', $student) }}" class="text-accent hover:text-accent-hover">{{ $student->full_name }}</a>
                                        @if (! $student->is_active && $lastSection)
                                            <span class="mt-0.5 block text-sm font-normal text-ink-muted">Last: {{ $lastSection }}</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 pr-4 sm:px-5">
                                        <span class="lms-roll-no text-ink">{{ $rollDisplay !== '' ? $rollDisplay : '—' }}</span>
                                    </td>
                                    @include('lms.partials.portal-password-inline-edit', [
                                        'formAction' => route('students.accounts.update', $student),
                                        'password' => $student->user?->portal_password,
                                        'hiddenFields' => $filterQueryParams ?? [],
                                        'showDelete' => (bool) ($section['is_inactive_section'] ?? false),
                                        'deleteAction' => route('students.purge', $student),
                                        'deleteConfirmName' => $student->full_name,
                                        'largeText' => true,
                                    ])
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endforeach
    </div>
@endif
