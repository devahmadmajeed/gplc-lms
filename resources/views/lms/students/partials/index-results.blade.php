@if ($students->isEmpty())
    <p class="px-4 py-4 text-sm text-ink-muted sm:px-5">No students match your filters.</p>
@else
    <div class="lms-bordered-table-wrap">
        <table class="lms-bordered-table lms-bordered-table--flush-top lms-students-index-table">
                <thead>
                    <tr>
                        <th class="lms-students-col-sr whitespace-nowrap">Sr no</th>
                        <th class="lms-students-col-roll whitespace-nowrap">Roll no</th>
                        <th>Student</th>
                        <th>Father name</th>
                        <th class="lms-students-col-batch">Class / batch</th>
                        <th>Contact</th>
                        <th class="lms-students-col-actions text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($students as $student)
                        @php
                            $enrollment = $student->rosterEnrollment();
                            $batch = $enrollment?->batch;
                            $photoUrl = $student->picturePublicUrl();
                            $showLastPlacement = ! $student->is_active || $student->currentEnrollment === null;
                        @endphp
                        <tr>
                            <td class="lms-students-col-sr text-center tabular-nums text-ink-muted">
                                {{ ($students->firstItem() ?? 1) + $loop->index }}
                            </td>
                            <td class="lms-students-col-roll">
                                <span class="lms-roll-no font-medium text-ink">{{ \App\Support\StudentRoll::display($enrollment?->roll_no ?? '') }}</span>
                            </td>
                            <td>
                                <div class="flex items-center gap-3">
                                    <div class="h-10 w-10 shrink-0 overflow-hidden rounded-full border border-border bg-surface-muted ring-1 ring-black/5">
                                        @if ($photoUrl)
                                            <img src="{{ $photoUrl }}" alt="" class="h-full w-full object-cover" width="40" height="40" loading="lazy">
                                        @else
                                            <div class="flex h-full w-full items-center justify-center text-xs font-bold text-ink-muted">
                                                {{ mb_strtoupper(mb_substr($student->full_name, 0, 1)) }}
                                            </div>
                                        @endif
                                    </div>
                                    <span class="font-medium text-ink">{{ $student->full_name }}</span>
                                </div>
                            </td>
                            <td class="text-ink-muted">{{ $student->father_name ?: '—' }}</td>
                            <td class="lms-students-col-batch text-ink-muted">
                                @if ($batch)
                                    {{ $batch->displayLabel() }}
                                    @if ($showLastPlacement && $enrollment && $enrollment->status !== 'active')
                                        <span class="block text-xs text-ink-muted/80">Last: {{ ucfirst($enrollment->status) }}</span>
                                    @endif
                                @else
                                    —
                                @endif
                            </td>
                            <td class="text-ink-muted">{{ \App\Support\StudentContactPhones::display($student->student_mobile !== null && $student->student_mobile !== '' ? $student->student_mobile : $student->parent_mobile) }}</td>
                            <td class="lms-students-col-actions text-right">
                                <x-lms.actions-dropdown
                                    :iconOnly="true"
                                    :menuId="'student-'.$student->id"
                                    exclusiveGroup="students-index"
                                    label="Actions for {{ $student->full_name }}"
                                >
                                    <button
                                        type="button"
                                        role="menuitem"
                                        class="lms-assignment-menu-item w-full whitespace-nowrap"
                                        @click="$dispatch('receive-fees', { studentId: {{ $student->id }}, studentName: @js($student->full_name) })"
                                    >
                                        <x-icons name="banknotes" class="h-4 w-4 shrink-0 text-emerald-600" aria-hidden="true" />
                                        <span>Receive Fees</span>
                                    </button>
                                    <a href="{{ route('students.fee-record.print', $student) }}" target="_blank" rel="noopener noreferrer" role="menuitem" class="lms-assignment-menu-item whitespace-nowrap">
                                        <x-icons name="document-text" class="h-4 w-4 shrink-0 text-accent" aria-hidden="true" />
                                        <span>Fees Ledger</span>
                                    </a>
                                    <a href="{{ route('students.show', $student) }}" role="menuitem" class="lms-assignment-menu-item whitespace-nowrap">
                                        <x-icons name="identification" class="h-4 w-4 shrink-0 text-ink-muted" aria-hidden="true" />
                                        <span>Profile</span>
                                    </a>
                                    <a href="{{ route('students.progress', $student) }}" role="menuitem" class="lms-assignment-menu-item whitespace-nowrap">
                                        <x-icons name="chart" class="h-4 w-4 shrink-0 text-accent" aria-hidden="true" />
                                        <span>Academic record</span>
                                    </a>
                                    <a href="{{ route('students.edit', $student) }}" role="menuitem" class="lms-assignment-menu-item whitespace-nowrap">
                                        <x-icons name="document" class="h-4 w-4 shrink-0 text-ink-muted" aria-hidden="true" />
                                        <span>Edit</span>
                                    </a>
                                    @if ($student->is_active)
                                        <form
                                            method="post"
                                            action="{{ route('students.deactivate', $student) }}"
                                            onsubmit="return confirm('Deactivate this student? They will be removed from their current class. Fee history stays on file.');"
                                        >
                                            @csrf
                                            <button type="submit" role="menuitem" class="lms-assignment-menu-item w-full whitespace-nowrap text-red-700 hover:bg-red-50">
                                                <x-icons name="x-mark" class="h-4 w-4 shrink-0 text-red-600" aria-hidden="true" />
                                                <span>Deactivate</span>
                                            </button>
                                        </form>
                                    @else
                                        <form
                                            method="post"
                                            action="{{ route('students.purge', $student) }}"
                                            onsubmit="const typed = prompt('Type the student full name to confirm permanent delete:', ''); if (typed === null) { return false; } this.querySelector('[name=purge_confirm]').value = typed; return confirm('Permanently delete this student and all fee, enrollment, and portal data? This cannot be undone.');"
                                        >
                                            @csrf
                                            <input type="hidden" name="purge_confirm" value="">
                                            <input type="hidden" name="_return" value="index">
                                            @foreach ($filterQueryParams ?? [] as $name => $value)
                                                @if ($value !== null && $value !== '')
                                                    <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                                                @endif
                                            @endforeach
                                            <input type="hidden" name="status" value="{{ $status ?? 'inactive' }}">
                                            <button type="submit" role="menuitem" class="lms-assignment-menu-item w-full whitespace-nowrap text-red-700 hover:bg-red-50">
                                                <x-icons name="trash" class="h-4 w-4 shrink-0 text-red-600" aria-hidden="true" />
                                                <span>Delete permanently</span>
                                            </button>
                                        </form>
                                    @endif
                                </x-lms.actions-dropdown>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
    </div>
    <div class="mt-4 border-t border-border px-4 pt-4 sm:px-5">
        {{ $students->links() }}
    </div>
@endif
