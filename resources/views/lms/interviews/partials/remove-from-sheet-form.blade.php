@props([
    'session',
    'entry',
])
@php
    $formId = 'remove-interview-entry-'.$entry->id;
@endphp

<form id="{{ $formId }}" method="post" action="{{ route('interviews.entries.destroy', ['interview' => $session, 'entry' => $entry]) }}" class="hidden">
    @csrf
    @method('DELETE')
</form>
