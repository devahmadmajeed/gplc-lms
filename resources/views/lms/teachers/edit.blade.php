@extends('layouts.app')
@section('title', ($user->hasResigned() ? 'Resigned teacher' : 'Edit teacher').' — '.config('app.name'))
@section('heading', $user->hasResigned() ? 'Resigned teacher' : 'Edit teacher')
@section('content')
    @include('lms.partials.flash-alerts')
    <div class="mb-6"><a href="{{ route('teachers.index', $user->hasResigned() ? ['status' => 'resigned'] : []) }}" class="text-sm font-semibold text-accent">← Teachers</a></div>

    @if ($user->hasResigned())
        <div class="mb-6 overflow-hidden rounded-2xl border border-amber-200 bg-gradient-to-br from-amber-50 via-white to-amber-50/40 shadow-card ring-1 ring-amber-100/80">
            <div class="flex flex-wrap items-start gap-4 px-5 py-4 sm:px-6 sm:py-5">
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border border-amber-200 bg-amber-100/80 text-amber-900">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z"/>
                    </svg>
                </div>
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-base font-semibold text-amber-950">{{ $user->name }}</h2>
                        <span class="inline-flex items-center rounded-md border border-amber-300 bg-amber-100 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-amber-950">Resigned</span>
                    </div>
                    <p class="mt-1 text-sm text-amber-950/80">
                        Marked resigned on
                        <span class="font-semibold">{{ $user->resigned_at?->timezone(config('app.timezone'))->format('d M Y') }}</span>
                        · portal sign-in is blocked
                    </p>
                    <ul class="mt-3 grid gap-1.5 text-sm text-amber-950/90 sm:grid-cols-2">
                        <li class="flex gap-2"><span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-amber-600"></span><span>Important study materials merged to co-teachers</span></li>
                        <li class="flex gap-2"><span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-amber-600"></span><span>Class/subject assignments cleared</span></li>
                        <li class="flex gap-2"><span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-amber-600"></span><span>Other content kept for admin records</span></li>
                        <li class="flex gap-2"><span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-amber-600"></span><span>Hidden from the student portal</span></li>
                    </ul>
                </div>
            </div>
        </div>
    @endif

    <x-lms.data-shell :title="$user->hasResigned() ? 'Account record' : 'Teacher account'">
        @if ($user->hasResigned())
            <div class="mb-6 rounded-xl border border-border bg-surface-muted/40 px-4 py-3 text-sm text-ink-muted">
                Profile details below can still be updated for records. Teaching assignments and portal login are no longer active for this teacher.
            </div>
        @elseif (filled($user->portal_password))
            <dl class="mb-6 grid gap-2 rounded-xl border border-emerald-200 bg-emerald-50/60 px-4 py-3 text-sm sm:grid-cols-2">
                <div>
                    <dt class="text-xs font-semibold uppercase text-emerald-900/80">Portal sign-in name</dt>
                    <dd class="mt-0.5 font-semibold text-emerald-950">{{ $user->name }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase text-emerald-900/80">Portal password (admin)</dt>
                    <dd class="mt-0.5 font-mono font-semibold text-emerald-950">{{ $user->portal_password }}</dd>
                </div>
            </dl>
        @else
            <p class="mb-6 rounded-xl border border-amber-200 bg-amber-50/80 px-4 py-3 text-xs text-amber-950">No stored password yet. Set a new password below to save it for admin reference.</p>
        @endif

        <form method="post" action="{{ route('teachers.update', $user) }}" enctype="multipart/form-data" class="grid max-w-4xl gap-4">
            @csrf
            @method('PUT')
            @include('lms.teachers.partials.form-fields', ['user' => $user])
            @unless ($user->hasResigned())
                @include('lms.teachers.partials.teaching-assignments')
            @endunless
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                @unless ($user->hasResigned())
                    <label class="block">
                        <span class="mb-1.5 block text-xs font-semibold uppercase text-ink-muted">New portal password</span>
                        <input type="password" name="password" autocomplete="new-password" class="w-full rounded-xl border border-border px-3 py-2.5 text-sm" placeholder="Leave blank to keep current password">
                    </label>
                @endunless

                <div class="rounded-xl border border-border bg-surface-muted/30 p-4 {{ $user->hasResigned() ? 'md:col-span-2' : 'md:col-span-2' }}">
                    @php $photoUrl = $user->picturePublicUrl(); @endphp
                    @if ($photoUrl)
                        <div class="mb-3 flex items-center gap-4">
                            <img src="{{ $photoUrl }}" alt="" class="h-20 w-20 rounded-2xl border border-border object-cover {{ $user->hasResigned() ? 'opacity-80 grayscale-[30%]' : '' }}">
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

                <div class="flex flex-wrap gap-3 border-t border-border pt-4 md:col-span-2">
                    <button type="submit" class="rounded-xl bg-accent px-5 py-2.5 text-sm font-semibold text-white">Save changes</button>
                    <a href="{{ route('teachers.index', $user->hasResigned() ? ['status' => 'resigned'] : []) }}" class="rounded-xl border border-border px-5 py-2.5 text-sm font-semibold">Cancel</a>
                </div>
            </div>
        </form>

        @unless ($user->hasResigned())
            <div class="mt-8 border-t border-border pt-6">
                <div class="rounded-2xl border border-amber-200 bg-gradient-to-br from-amber-50/90 to-white p-5 shadow-sm ring-1 ring-amber-100/70">
                    <h3 class="text-sm font-semibold text-amber-950">Mark as resigned</h3>
                    <p class="mt-1.5 max-w-2xl text-sm text-amber-950/80">Use when this teacher leaves and a co-teacher remains on the same class/subject. Important study materials move to the on-duty teacher. Assignments, quizzes, outlines, and marksheets stay for admin only and are hidden from students. Portal login is blocked.</p>
                    <form method="post" action="{{ route('teachers.resign', $user) }}" class="mt-4" onsubmit="return confirm('Mark this teacher as resigned?\n\n• Important study materials will merge to the co-teacher on each shared class/subject.\n• Other content stays for admin but is hidden from students.\n• Teaching assignments are cleared and portal login is blocked.');">
                        @csrf
                        <button type="submit" class="rounded-xl border border-amber-300 bg-amber-100 px-5 py-2.5 text-sm font-semibold text-amber-950 hover:bg-amber-200/80">Mark as resigned</button>
                    </form>
                </div>
            </div>
        @endunless

        <div class="mt-8 border-t border-border pt-6">
            <div class="rounded-2xl border border-red-200 bg-red-50/50 p-5">
                <h3 class="text-sm font-semibold text-red-900">Delete teacher</h3>
                <p class="mt-1.5 max-w-2xl text-sm text-red-900/75">Permanently remove this account. Prefer resign when you need to keep historical records.</p>
                <form method="post" action="{{ route('teachers.destroy', $user) }}" class="mt-4" onsubmit="return confirm('Delete this teacher account? Batch subject assignments will be cleared.');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="rounded-xl border border-red-300 bg-white px-5 py-2.5 text-sm font-semibold text-red-800 hover:bg-red-100">Delete teacher</button>
                </form>
            </div>
        </div>
    </x-lms.data-shell>
@endsection
