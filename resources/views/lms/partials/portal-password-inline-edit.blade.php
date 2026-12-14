@php
    $password = $password ?? null;
    $hiddenFields = $hiddenFields ?? [];
    $showDelete = (bool) ($showDelete ?? false);
    $deleteAction = $deleteAction ?? null;
    $deleteConfirmName = $deleteConfirmName ?? '';
    $profileEditUrl = $profileEditUrl ?? null;
    $simpleDeleteAction = $simpleDeleteAction ?? null;
    $simpleDeleteConfirm = $simpleDeleteConfirm ?? 'Delete this account?';
    $editPasswordLabel = $editPasswordLabel ?? ($profileEditUrl ? 'Password' : 'Edit');
    $largeText = (bool) ($largeText ?? false);
    $cellClass = $cellClass ?? ($largeText
        ? 'min-w-0 px-4 py-3 text-base text-ink sm:px-5'
        : 'min-w-0 px-4 py-2.5 font-mono text-xs text-ink sm:px-5');
    $inputClass = $largeText
        ? 'w-full min-w-0 flex-1 rounded-lg border border-border bg-surface px-2.5 py-1.5 text-base text-ink shadow-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20 sm:min-w-[10rem]'
        : 'w-full min-w-0 flex-1 rounded-lg border border-border bg-surface px-2.5 py-1.5 font-mono text-xs text-ink shadow-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20 sm:min-w-[10rem]';
    $buttonClass = $largeText
        ? 'rounded-lg px-3 py-1.5 text-sm font-semibold'
        : 'rounded-lg px-3 py-1.5 text-xs font-semibold';
    $actionsCellClass = $actionsCellClass ?? ($largeText
        ? 'shrink-0 whitespace-nowrap px-4 py-3 text-right align-top sm:px-5'
        : 'shrink-0 whitespace-nowrap px-4 py-2.5 text-right align-top sm:px-5');
    $labelClass = $largeText ? 'block text-sm font-semibold text-red-800' : 'block text-xs font-semibold text-red-800';
    $confirmInputClass = $largeText
        ? 'mt-1 w-full rounded-lg border border-red-200 bg-white px-2.5 py-1.5 text-sm font-normal text-ink shadow-sm outline-none focus:border-red-400 focus:ring-2 focus:ring-red-200'
        : 'mt-1 w-full rounded-lg border border-red-200 bg-white px-2.5 py-1.5 text-xs font-normal text-ink shadow-sm outline-none focus:border-red-400 focus:ring-2 focus:ring-red-200';
    $checkboxLabelClass = $largeText ? 'mt-2 flex items-center gap-2 text-sm text-ink-muted' : 'mt-2 flex items-center gap-2 text-xs text-ink-muted';
@endphp

<td class="{{ $cellClass }}">
    <span x-show="!editing">
        @if (filled($password))
            {{ $password }}
        @else
            <span class="text-ink-muted">Not set</span>
        @endif
    </span>
    <form
        x-show="editing"
        x-cloak
        method="post"
        action="{{ $formAction }}"
        class="flex w-full max-w-md flex-col gap-2 sm:flex-row sm:flex-wrap sm:items-center"
    >
        @csrf
        @method('PUT')
        @foreach ($hiddenFields as $name => $value)
            @if ($value !== null && $value !== '')
                <input type="hidden" name="{{ $name }}" value="{{ $value }}">
            @endif
        @endforeach
        <input
            type="text"
            name="password"
            required
            minlength="4"
            maxlength="255"
            autocomplete="new-password"
            class="{{ $inputClass }}"
            placeholder="New password"
            x-ref="passwordInput"
            x-init="$watch('editing', value => { if (value) { $nextTick(() => $refs.passwordInput?.focus()); } })"
        >
        <div class="flex flex-wrap gap-2">
            <button type="submit" class="{{ $buttonClass }} bg-accent text-white hover:bg-accent-hover">
                Save
            </button>
            <button type="button" @click="editing = false" class="{{ $buttonClass }} border border-border text-ink-muted hover:bg-surface-muted">
                Cancel
            </button>
        </div>
    </form>
</td>
<td class="{{ $actionsCellClass }}">
    <div class="flex flex-wrap justify-end gap-2">
        <button
            type="button"
            x-show="!editing && !deleting"
            @click="editing = true; deleting = false"
            class="inline-flex {{ $buttonClass }} border border-border bg-surface text-accent shadow-sm hover:bg-surface-muted"
        >
            {{ $editPasswordLabel }}
        </button>
        @if ($profileEditUrl)
            <a
                href="{{ $profileEditUrl }}"
                x-show="!editing && !deleting"
                class="inline-flex {{ $buttonClass }} border border-border bg-surface text-ink shadow-sm hover:bg-surface-muted"
            >Edit</a>
        @endif
        @if ($simpleDeleteAction)
            <form
                method="post"
                action="{{ $simpleDeleteAction }}"
                class="inline"
                x-show="!editing && !deleting"
                onsubmit="return confirm(@js($simpleDeleteConfirm));"
            >
                @csrf
                @method('DELETE')
                <button type="submit" class="inline-flex {{ $buttonClass }} border border-red-200 bg-red-50 text-red-800 shadow-sm hover:bg-red-100">
                    Delete
                </button>
            </form>
        @endif
        @if ($showDelete && $deleteAction)
            <button
                type="button"
                @click="deleting = true; editing = false"
                class="inline-flex {{ $buttonClass }} border border-red-200 bg-red-50 text-red-800 shadow-sm hover:bg-red-100"
            >
                Delete
            </button>
        @endif
    </div>
    @if ($showDelete && $deleteAction)
        <form
            x-show="deleting"
            x-cloak
            method="post"
            action="{{ $deleteAction }}"
            class="mt-2 w-full max-w-xs text-left"
            onsubmit="return confirm('Permanently delete this student and all fee, enrollment, and portal data? This cannot be undone.');"
        >
            @csrf
            @foreach ($hiddenFields as $name => $value)
                @if ($value !== null && $value !== '')
                    <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                @endif
            @endforeach
            <input type="hidden" name="_return" value="accounts">
            <label class="{{ $labelClass }}">
                Type full name to confirm
                <input
                    type="text"
                    name="purge_confirm"
                    required
                    autocomplete="off"
                    class="{{ $confirmInputClass }}"
                    placeholder="{{ $deleteConfirmName }}"
                    x-ref="deleteConfirmInput"
                    x-init="$watch('deleting', value => { if (value) { $nextTick(() => $refs.deleteConfirmInput?.focus()); } })"
                >
            </label>
            <label class="{{ $checkboxLabelClass }}">
                <input type="checkbox" name="delete_portal_user" value="1" class="rounded border-border text-red-600 focus:ring-red-200">
                Also delete portal login user
            </label>
            <div class="mt-2 flex flex-wrap gap-2">
                <button type="submit" class="{{ $buttonClass }} bg-red-700 text-white hover:bg-red-800">
                    Confirm delete
                </button>
                <button type="button" @click="deleting = false" class="{{ $buttonClass }} border border-border text-ink-muted hover:bg-surface-muted">
                    Cancel
                </button>
            </div>
        </form>
    @endif
</td>
