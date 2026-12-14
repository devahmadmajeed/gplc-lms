@extends('layouts.app')

@section('title', 'Prior semester dues — '.config('app.name'))
@section('heading', 'Prior semester dues')
@section('content')
    @include('lms.partials.flash-alerts')

    @include('lms.partials.student-roster-filters', [
        'action' => route('fees.prior-semester-dues'),
        'resetUrl' => route('fees.prior-semester-dues'),
        'q' => $q,
        'gender' => $gender ?? '',
        'batchId' => $batchId,
        'batchesForFilter' => $batchesForFilter,
        'hiddenFields' => [
            'installment_upto' => $installmentUpto ?? null,
        ],
        'searchPlaceholder' => 'Name or roll number (e.g. '.\App\Support\StudentRoll::prefix().'101)',
        'autofocusSearch' => true,
        'liveTarget' => 'lms-prior-semester-dues-results',
    ])

    <form method="get" action="{{ route('fees.prior-semester-dues') }}" class="mb-4 flex flex-wrap items-end gap-3">
        <input type="hidden" name="q" value="{{ $q }}">
        <input type="hidden" name="batch_id" value="{{ $batchId }}">
        <input type="hidden" name="gender" value="{{ $gender ?? '' }}">
        <label class="block w-56 max-w-full">
            <span class="mb-1 block text-xs font-semibold uppercase text-ink-muted">Current semester pending up to</span>
            <select name="installment_upto" class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm" onchange="this.form.submit()">
                <option value="" @selected(empty($installmentUpto))>All installments</option>
                <option value="1" @selected((int) ($installmentUpto ?? 0) === 1)>Installment 1</option>
                <option value="2" @selected((int) ($installmentUpto ?? 0) === 2)>Installment 2</option>
                <option value="3" @selected((int) ($installmentUpto ?? 0) === 3)>Installment 3</option>
            </select>
        </label>
    </form>

    <x-lms.data-shell title="Students with previous or current semester balances">
        <div id="lms-prior-semester-dues-results">
            @include('lms.fees.partials.prior-semester-dues-results', ['rows' => $rows])
        </div>
    </x-lms.data-shell>
@endsection
