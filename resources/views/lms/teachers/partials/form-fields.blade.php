@php
    /** @var \App\Models\User|null $user */
    $user = $user ?? null;
    $academicInfoRows = old('academic_info', $user?->teacher_academic_info ?? []);
    if (! is_array($academicInfoRows) || $academicInfoRows === []) {
        $academicInfoRows = [['institute_name' => '', 'degree' => '', 'year' => '', 'grade_or_marks' => '']];
    }
    $gender = old('gender', $user?->gender);
    $lockName = (bool) ($lockName ?? false);
@endphp

<div class="grid grid-cols-1 gap-4 md:grid-cols-2">
    <div class="block md:col-span-2">
        <span class="mb-1.5 block text-xs font-semibold uppercase text-ink-muted">Full name</span>
        @if ($lockName)
            <div class="w-full rounded-xl border border-border bg-surface-muted/50 px-3 py-2.5 text-sm font-semibold text-ink">
                {{ $user?->name }}
            </div>
            <p class="mt-1.5 text-xs text-ink-muted">Your sign-in name is set by the office and cannot be changed here.</p>
        @else
            <label class="block">
                <input name="name" value="{{ old('name', $user?->name) }}" required class="w-full rounded-xl border border-border px-3 py-2.5 text-sm">
            </label>
        @endif
    </div>

    <label class="block">
        <span class="mb-1.5 block text-xs font-semibold uppercase text-ink-muted">Date of joining</span>
        <input type="date" name="date_of_joining" value="{{ old('date_of_joining', optional($user?->date_of_joining)->format('Y-m-d') ?: now()->toDateString()) }}" class="w-full rounded-xl border border-border px-3 py-2.5 text-sm">
    </label>

    <label class="block">
        <span class="mb-1.5 block text-xs font-semibold uppercase text-ink-muted">Email</span>
        <input type="email" name="email" value="{{ old('email', $user?->email) }}" class="w-full rounded-xl border border-border px-3 py-2.5 text-sm" placeholder="For system / recovery only">
    </label>

    <label class="block">
        <span class="mb-1.5 block text-xs font-semibold uppercase text-ink-muted">Gender</span>
        <select name="gender" class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm">
            <option value="" @selected(! $gender)>— Select —</option>
            <option value="male" @selected($gender === 'male')>Male</option>
            <option value="female" @selected($gender === 'female')>Female</option>
            <option value="other" @selected($gender === 'other')>Other</option>
            <option value="unspecified" @selected($gender === 'unspecified')>Prefer not to say</option>
        </select>
    </label>

    <label class="block">
        <span class="mb-1.5 block text-xs font-semibold uppercase text-ink-muted">Phone number</span>
        <input type="text" name="phone" value="{{ old('phone', $user?->phone) }}" maxlength="32" class="w-full rounded-xl border border-border px-3 py-2.5 text-sm" placeholder="e.g. 03001234567">
    </label>

    <label class="block">
        <span class="mb-1.5 block text-xs font-semibold uppercase text-ink-muted">Date of birth</span>
        <input type="date" name="date_of_birth" value="{{ old('date_of_birth', optional($user?->date_of_birth)->format('Y-m-d')) }}" data-lms-date-no-default="1" class="w-full rounded-xl border border-border px-3 py-2.5 text-sm">
    </label>

    <label class="block">
        <span class="mb-1.5 block text-xs font-semibold uppercase text-ink-muted">Father name</span>
        <input type="text" name="father_name" value="{{ old('father_name', $user?->father_name) }}" maxlength="255" class="w-full rounded-xl border border-border px-3 py-2.5 text-sm">
    </label>

    <label class="block md:col-span-2">
        <span class="mb-1.5 block text-xs font-semibold uppercase text-ink-muted">CNIC no.</span>
        <input type="text" name="cnic" value="{{ old('cnic', $user?->cnic) }}" maxlength="32" class="w-full max-w-md rounded-xl border border-border px-3 py-2.5 text-sm" placeholder="e.g. 35202-1234567-1">
    </label>
</div>

<div
    class="mt-4 rounded-xl border border-border bg-surface-muted/30 p-4"
    x-data="{
        rows: @js($academicInfoRows),
        addRow() { this.rows.push({ institute_name: '', degree: '', year: '', grade_or_marks: '' }); },
        removeRow(index) { if (this.rows.length > 1) { this.rows.splice(index, 1); } },
    }"
>
    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
        <p class="text-xs font-semibold uppercase tracking-wide text-ink-muted">Academic qualifications</p>
        <button type="button" class="shrink-0 rounded-lg border border-border bg-surface px-3 py-1.5 text-xs font-semibold text-accent hover:bg-surface-muted" @click="addRow()">+ Add degree</button>
    </div>

    <div class="hidden overflow-x-auto md:block">
        <table class="w-full min-w-[720px] text-left text-sm">
            <thead>
                <tr class="border-b border-border text-xs font-semibold uppercase tracking-wide text-ink-muted">
                    <th class="pb-2 pr-3 font-semibold">School / institute</th>
                    <th class="pb-2 pr-3 font-semibold">Degree</th>
                    <th class="w-24 pb-2 pr-3 font-semibold">Year</th>
                    <th class="w-36 pb-2 pr-3 font-semibold">Grade / marks</th>
                    <th class="w-16 pb-2 text-right font-semibold"></th>
                </tr>
            </thead>
            <tbody>
                <template x-for="(row, idx) in rows" :key="idx">
                    <tr class="border-b border-border/70 align-top last:border-0">
                        <td class="py-2 pr-3">
                            <input type="text" :name="'academic_info[' + idx + '][institute_name]'" x-model="row.institute_name" maxlength="255" class="w-full rounded-lg border border-border px-2.5 py-2 text-sm" placeholder="University or college">
                        </td>
                        <td class="py-2 pr-3">
                            <input type="text" :name="'academic_info[' + idx + '][degree]'" x-model="row.degree" maxlength="255" class="w-full rounded-lg border border-border px-2.5 py-2 text-sm" placeholder="LLB, MPhil">
                        </td>
                        <td class="py-2 pr-3">
                            <input type="number" :name="'academic_info[' + idx + '][year]'" x-model="row.year" min="1900" max="2100" class="w-full rounded-lg border border-border px-2.5 py-2 text-sm" placeholder="2020">
                        </td>
                        <td class="py-2 pr-3">
                            <input type="text" :name="'academic_info[' + idx + '][grade_or_marks]'" x-model="row.grade_or_marks" maxlength="64" class="w-full rounded-lg border border-border px-2.5 py-2 text-sm" placeholder="A, 3.5 CGPA">
                        </td>
                        <td class="py-2 text-right">
                            <button type="button" class="text-xs font-semibold text-red-700 hover:text-red-900" x-show="rows.length > 1" @click="removeRow(idx)">Remove</button>
                        </td>
                    </tr>
                </template>
            </tbody>
        </table>
    </div>

    {{-- Stacked 2-column rows on small screens --}}
    <div class="space-y-3 md:hidden">
        <template x-for="(row, idx) in rows" :key="'m-' + idx">
            <div class="rounded-lg border border-border bg-surface p-3">
                <div class="mb-2 flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold uppercase text-ink-muted">Degree <span x-text="idx + 1"></span></span>
                    <button type="button" class="text-xs font-semibold text-red-700" x-show="rows.length > 1" @click="removeRow(idx)">Remove</button>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <label class="col-span-2 block">
                        <span class="mb-1 block text-[11px] font-semibold uppercase text-ink-muted">Institute</span>
                        <input type="text" :name="'academic_info[' + idx + '][institute_name]'" x-model="row.institute_name" maxlength="255" class="w-full rounded-lg border border-border px-2.5 py-2 text-sm">
                    </label>
                    <label class="block">
                        <span class="mb-1 block text-[11px] font-semibold uppercase text-ink-muted">Degree</span>
                        <input type="text" :name="'academic_info[' + idx + '][degree]'" x-model="row.degree" maxlength="255" class="w-full rounded-lg border border-border px-2.5 py-2 text-sm">
                    </label>
                    <label class="block">
                        <span class="mb-1 block text-[11px] font-semibold uppercase text-ink-muted">Year</span>
                        <input type="number" :name="'academic_info[' + idx + '][year]'" x-model="row.year" min="1900" max="2100" class="w-full rounded-lg border border-border px-2.5 py-2 text-sm">
                    </label>
                    <label class="col-span-2 block">
                        <span class="mb-1 block text-[11px] font-semibold uppercase text-ink-muted">Grade / marks</span>
                        <input type="text" :name="'academic_info[' + idx + '][grade_or_marks]'" x-model="row.grade_or_marks" maxlength="64" class="w-full rounded-lg border border-border px-2.5 py-2 text-sm">
                    </label>
                </div>
            </div>
        </template>
    </div>
</div>
