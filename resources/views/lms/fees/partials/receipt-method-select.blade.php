@php
    $methodValue = old('method', $methodDefault ?? 'cash');
@endphp
<select name="method" class="lms-select w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm text-ink shadow-sm">
    <option value="cash" @selected($methodValue === 'cash')>Cash</option>
    <option value="bank transfer" @selected($methodValue === 'bank transfer')>Bank</option>
</select>
