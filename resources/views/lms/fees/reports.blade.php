@extends('layouts.app')
@section('title', 'Fee reports — '.config('app.name'))
@section('heading', 'Fee reports')
@section('content')
    @include('lms.partials.flash-alerts')
    <x-lms.data-shell title="Student statement">
        <form method="get" class="mb-4 flex flex-wrap items-end gap-3">
            <label class="block"><span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Student</span>
                <select name="student_id" class="rounded-xl border border-border bg-surface px-3 py-2 text-sm">
                    <option value="">Select student</option>
                    @foreach ($students as $student)
                        <option value="{{ $student->id }}" @selected((string) $studentId === (string) $student->id)>{{ $student->full_name }}</option>
                    @endforeach
                </select>
            </label>
            <button class="rounded-xl border border-border px-4 py-2 text-sm font-semibold text-ink">Load</button>
        </form>
        @if ($studentId)
            <div class="grid gap-6 lg:grid-cols-2">
                <div>
                    <ul class="space-y-1 text-sm">
                        @forelse ($charges as $c)
                            <li class="flex justify-between gap-3 border-b border-border/60 py-1"><span>{{ $c->title }} <span class="text-ink-muted">(@date($c->due_on))</span></span><span>@money((float) $c->amount)</span></li>
                        @empty
                            <li class="text-ink-muted">No charges.</li>
                        @endforelse
                    </ul>
                </div>
                <div>
                    <ul class="space-y-1 text-sm">
                        @forelse ($payments as $p)
                            <li class="flex justify-between gap-3 border-b border-border/60 py-1"><span>{{ $p->receipt_no }} <span class="text-ink-muted">(@date($p->paid_on))</span></span><span>@money((float) $p->amount)</span></li>
                        @empty
                            <li class="text-ink-muted">No payments.</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        @endif
    </x-lms.data-shell>
@endsection
