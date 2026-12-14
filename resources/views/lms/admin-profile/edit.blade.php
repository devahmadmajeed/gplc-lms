@extends('layouts.app')
@section('title', 'My profile — '.config('app.name'))
@section('heading', 'My profile')
@section('content')
    @include('lms.partials.flash-alerts')
    <div class="mb-6"><a href="{{ route('dashboard') }}" class="text-sm font-semibold text-accent">← Dashboard</a></div>

    <x-lms.data-shell title="Administrator account">
        @if (filled($user->portal_password))
            <dl class="mb-6 grid gap-2 rounded-xl border border-emerald-200 bg-emerald-50/60 px-4 py-3 text-sm sm:grid-cols-2">
                <div>
                    <dt class="text-xs font-semibold uppercase text-emerald-900/80">Administrator sign-in name</dt>
                    <dd class="mt-0.5 font-semibold text-emerald-950">{{ $user->name }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase text-emerald-900/80">Portal password</dt>
                    <dd class="mt-0.5 font-mono font-semibold text-emerald-950">{{ $user->portal_password }}</dd>
                </div>
            </dl>
        @endif
        <form method="post" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="grid max-w-lg gap-4">
            @csrf
            @method('PUT')
            <label class="block">
                <span class="mb-1.5 block text-xs font-semibold uppercase text-ink-muted">Full name</span>
                <input name="name" value="{{ old('name', $user->name) }}" required class="w-full rounded-xl border border-border px-3 py-2.5 text-sm">
            </label>
            <label class="block">
                <input type="email" name="email" value="{{ old('email', $user->email) }}" class="w-full rounded-xl border border-border px-3 py-2.5 text-sm" placeholder="For recovery / notifications only">
            </label>
            <label class="block">
                <input type="password" name="password" autocomplete="new-password" class="w-full rounded-xl border border-border px-3 py-2.5 text-sm" placeholder="Leave blank to keep current password">
            </label>

            <div class="rounded-xl border border-border bg-surface-muted/30 p-4">
                @php $photoUrl = $user->picturePublicUrl(); @endphp
                @if ($photoUrl)
                    <div class="mb-3 flex items-center gap-4">
                        <img src="{{ $photoUrl }}" alt="" class="h-20 w-20 rounded-2xl border border-border object-cover">
                        <label class="flex items-center gap-2 text-sm text-ink">
                            <input type="checkbox" name="remove_photo" value="1" class="rounded border-border text-accent">
                            Remove current photo
                        </label>
                    </div>
                @endif
                <label class="block">
                    <span class="mb-1.5 block text-xs font-semibold text-ink-muted">{{ $photoUrl ? 'Replace photo' : 'Upload photo' }}</span>
                    <input type="file" name="photo" accept="image/jpeg,image/png,image/webp,image/jpg" class="w-full text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-accent-soft file:px-3 file:py-2 file:text-sm file:font-semibold file:text-accent">
                </label>
            </div>

            <div class="flex flex-wrap gap-3 border-t border-border pt-4">
                <button type="submit" class="rounded-xl bg-accent px-5 py-2.5 text-sm font-semibold text-white">Save changes</button>
                <a href="{{ route('dashboard') }}" class="rounded-xl border border-border px-5 py-2.5 text-sm font-semibold">Cancel</a>
            </div>
        </form>
    </x-lms.data-shell>
@endsection
