@extends('layouts.app')
@section('title', 'Settings — '.config('app.name'))
@section('heading', 'Settings')
@section('content')
    @include('lms.settings.partials.nav')

    @include('lms.partials.flash-alerts')

    <form method="post" action="{{ route('settings.update') }}" enctype="multipart/form-data" class="mt-6 space-y-6">
        @csrf
        @method('PUT')

        <div class="grid gap-6 lg:grid-cols-2">
            <x-lms.data-shell title="LMS name &amp; header">
                <label class="mb-4 block">
                    <span class="mb-1.5 block text-xs font-semibold text-ink-muted">Public LMS / institute display name</span>
                    <input
                        type="text"
                        name="brand_display_name"
                        value="{{ old('brand_display_name', $institute->brand_display_name) }}"
                        maxlength="255"
                        class="w-full rounded-xl border border-border px-3 py-2.5 text-sm shadow-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20"
                        placeholder="{{ config('app.name') }}"
                    />
                    @error('brand_display_name')
                        <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </label>

                <label class="mb-4 block">
                    <span class="mb-1.5 block text-xs font-semibold text-ink-muted">Student roll number prefix</span>
                    <input
                        type="text"
                        name="roll_number_prefix"
                        value="{{ old('roll_number_prefix', $institute->roll_number_prefix ?? \App\Support\InstituteBranding::rollNumberPrefixBare()) }}"
                        maxlength="32"
                        class="w-full max-w-xs rounded-xl border border-border px-3 py-2.5 font-mono text-sm uppercase shadow-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20"
                        placeholder="PLC"
                    />
                    @error('roll_number_prefix')
                        <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </label>

                <label class="mb-4 block">
                    <span class="mb-1.5 block text-xs font-semibold text-ink-muted">Application number starts from</span>
                    <input
                        type="number"
                        name="application_number_start"
                        value="{{ old('application_number_start', $institute->application_number_start ?? 1000260011) }}"
                        min="1"
                        max="4294967295"
                        class="w-full max-w-xs rounded-xl border border-border px-3 py-2.5 font-mono text-sm shadow-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20"
                    />
                    <p class="mt-1 text-xs text-ink-muted">New applicants get the next unused number with no dashes. The next number to issue is {{ $nextApplicationNumber }}.</p>
                    @error('application_number_start')
                        <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </label>

                <label class="mb-4 block">
                    <span class="mb-1.5 block text-xs font-semibold text-ink-muted">System time standard</span>
                    <select
                        name="app_timezone"
                        class="lms-select w-full max-w-md rounded-xl border border-border bg-surface px-3 py-2.5 text-sm shadow-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20"
                    >
                        @foreach (config('lms.timezones', []) as $tz => $label)
                            <option value="{{ $tz }}" @selected(old('app_timezone', $institute->app_timezone ?? config('lms.app_timezone')) === $tz)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('app_timezone')
                        <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </label>

                <div class="rounded-xl border border-border bg-surface-muted/40 p-4">
                    @if (filled($institute->brand_header_logo_path))
                        <div class="mt-3 flex items-center gap-4">
                            <img src="{{ \App\Support\StoredPublicPath::url($institute->brand_header_logo_path) }}" alt="" class="h-12 w-auto max-w-[12rem] object-contain rounded-lg border border-border bg-white p-1">
                            <label class="flex items-center gap-2 text-sm text-ink">
                                <input type="checkbox" name="remove_header_logo" value="1" class="rounded border-border">
                                Remove saved header logo
                            </label>
                        </div>
                    @endif
                    <input type="file" name="header_logo" accept="image/*" class="mt-3 block w-full text-sm text-ink-muted file:mr-3 file:rounded-lg file:border-0 file:bg-accent file:px-3 file:py-2 file:text-xs file:font-semibold file:text-white">
                    @error('header_logo')
                        <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="mt-4 rounded-xl border border-indigo-200/80 bg-indigo-50/40 p-4">
                    <p class="text-xs font-semibold text-ink">Public landing / sign-in page</p>
                    @if (filled($institute->brand_landing_logo_path))
                        <div class="mt-3 flex flex-wrap items-center gap-4">
                            <img src="{{ \App\Support\StoredPublicPath::url($institute->brand_landing_logo_path) }}" alt="" class="h-14 max-w-full object-contain rounded-lg border border-border bg-white p-1" style="width: {{ (int) ($institute->brand_landing_logo_width_px ?? 180) }}px;">
                            <label class="flex items-center gap-2 text-sm text-ink">
                                <input type="checkbox" name="remove_landing_logo" value="1" class="rounded border-border">
                                Remove landing logo
                            </label>
                        </div>
                    @endif
                    <label class="mt-3 block">
                        <input type="file" name="landing_logo" accept="image/*" class="block w-full text-sm text-ink-muted file:mr-3 file:rounded-lg file:border-0 file:bg-accent file:px-3 file:py-2 file:text-xs file:font-semibold file:text-white">
                    </label>
                    <label class="mt-3 block max-w-xs">
                        <span class="mb-1 block text-xs font-semibold text-ink-muted">Logo width (pixels)</span>
                        <input type="number" name="landing_logo_width_px" min="80" max="420" value="{{ old('landing_logo_width_px', $institute->brand_landing_logo_width_px ?? 180) }}" class="w-full rounded-xl border border-border px-3 py-2 text-sm">
                    </label>
                    @if (filled($institute->brand_landing_background_path))
                        <div class="mt-4 flex flex-wrap items-center gap-4">
                            <img src="{{ \App\Support\StoredPublicPath::url($institute->brand_landing_background_path) }}" alt="" class="h-20 max-w-full rounded-lg border border-border object-cover">
                            <label class="flex items-center gap-2 text-sm text-ink">
                                <input type="checkbox" name="remove_landing_background" value="1" class="rounded border-border">
                                Remove background
                            </label>
                        </div>
                    @endif
                    <label class="mt-3 block">
                        <span class="mb-1 block text-xs font-semibold text-ink-muted">Background image</span>
                        <input type="file" name="landing_background" accept="image/*" class="block w-full text-sm text-ink-muted file:mr-3 file:rounded-lg file:border-0 file:bg-accent file:px-3 file:py-2 file:text-xs file:font-semibold file:text-white">
                    </label>
                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        <label class="block">
                            <span class="mb-1 block text-xs font-semibold text-ink-muted">Blur effect (%)</span>
                            <input type="number" name="landing_background_blur_percent" min="0" max="100" value="{{ old('landing_background_blur_percent', $institute->brand_landing_background_blur_percent ?? 12) }}" class="w-full rounded-xl border border-border px-3 py-2 text-sm">
                        </label>
                        <label class="block">
                            <span class="mb-1 block text-xs font-semibold text-ink-muted">Overlay opacity (%)</span>
                            <input type="number" name="landing_background_overlay_opacity_percent" min="0" max="100" value="{{ old('landing_background_overlay_opacity_percent', $institute->brand_landing_background_overlay_opacity_percent ?? 50) }}" class="w-full rounded-xl border border-border px-3 py-2 text-sm">
                        </label>
                    </div>
                </div>

                <div class="mt-4 rounded-xl border border-amber-200/80 bg-amber-50/40 p-4">
                    <p class="text-xs font-semibold text-ink">Offer letter GPLC icon</p>
                    <p class="mt-1 text-xs text-ink-muted">Shown on the offer letter preview and PDF. Leave empty to use the default GPLC crest.</p>
                    @if (filled($offerLetterLogoUrl ?? null))
                        <div class="mt-3 flex flex-wrap items-center gap-4">
                            <img src="{{ $offerLetterLogoUrl }}" alt="Offer letter GPLC icon" class="h-16 w-auto max-w-[8rem] object-contain rounded-lg border border-border bg-white p-1">
                            @if (filled($institute->brand_offer_letter_logo_path ?? null))
                                <label class="flex items-center gap-2 text-sm text-ink">
                                    <input type="checkbox" name="remove_offer_letter_logo" value="1" class="rounded border-border">
                                    Remove GPLC icon
                                </label>
                            @endif
                        </div>
                    @endif
                    <label class="mt-3 block">
                        <span class="mb-1 block text-xs font-semibold text-ink-muted">GPLC icon</span>
                        <input type="file" name="offer_letter_logo" accept="image/*" class="block w-full text-sm text-ink-muted file:mr-3 file:rounded-lg file:border-0 file:bg-accent file:px-3 file:py-2 file:text-xs file:font-semibold file:text-white">
                    </label>
                    @error('offer_letter_logo')
                        <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="mt-4 rounded-xl border border-sky-200/80 bg-sky-50/40 p-4">
                    <p class="text-xs font-semibold text-ink">Offer letter signature</p>
                    <p class="mt-1 text-xs text-ink-muted">Shown on the offer letter preview and PDF. Leave empty to use the default signature.</p>
                    @if (filled($offerLetterSignatureUrl ?? null))
                        <div class="mt-3 flex flex-wrap items-center gap-4">
                            <img src="{{ $offerLetterSignatureUrl }}" alt="Offer letter signature" class="h-16 w-auto max-w-[12rem] object-contain rounded-lg border border-border bg-white p-1">
                            @if (filled($institute->brand_offer_letter_signature_path ?? null))
                                <label class="flex items-center gap-2 text-sm text-ink">
                                    <input type="checkbox" name="remove_offer_letter_signature" value="1" class="rounded border-border">
                                    Remove signature
                                </label>
                            @endif
                        </div>
                    @endif
                    <label class="mt-3 block">
                        <span class="mb-1 block text-xs font-semibold text-ink-muted">Signature image</span>
                        <input type="file" name="offer_letter_signature" accept="image/*" class="block w-full text-sm text-ink-muted file:mr-3 file:rounded-lg file:border-0 file:bg-accent file:px-3 file:py-2 file:text-xs file:font-semibold file:text-white">
                    </label>
                    @error('offer_letter_signature')
                        <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="mt-4 rounded-xl border border-rose-200/80 bg-rose-50/40 p-4">
                    <p class="text-xs font-semibold text-ink">Offer letter email background</p>
                    <p class="mt-1 text-xs text-ink-muted">Shown faintly behind the offer letter email. Leave empty to use the landing page background.</p>
                    @if (filled($institute->brand_offer_letter_email_background_path) || filled($offerLetterEmailBackgroundUrl ?? null))
                        <div class="mt-3 flex flex-wrap items-center gap-4">
                            @if (filled($offerLetterEmailBackgroundUrl ?? null))
                                <img src="{{ $offerLetterEmailBackgroundUrl }}" alt="" class="h-20 max-w-full rounded-lg border border-border object-cover">
                            @endif
                            @if (filled($institute->brand_offer_letter_email_background_path))
                                <label class="flex items-center gap-2 text-sm text-ink">
                                    <input type="checkbox" name="remove_offer_letter_email_background" value="1" class="rounded border-border">
                                    Remove email background
                                </label>
                            @endif
                        </div>
                    @endif
                    <label class="mt-3 block">
                        <span class="mb-1 block text-xs font-semibold text-ink-muted">Background image</span>
                        <input type="file" name="offer_letter_email_background" accept="image/*" class="block w-full text-sm text-ink-muted file:mr-3 file:rounded-lg file:border-0 file:bg-accent file:px-3 file:py-2 file:text-xs file:font-semibold file:text-white">
                    </label>
                    @error('offer_letter_email_background')
                        <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>

            </x-lms.data-shell>

            <x-lms.data-shell title="Attendance sheet print logos">
                <p class="mb-4 text-sm text-ink-muted">Upload left and right logos for the printed attendance sheet header. If the left logo is not set, the header logo above is used.</p>
                <div class="space-y-4">
                    <div class="rounded-xl border border-border bg-surface-muted/40 p-4">
                        <p class="text-xs font-semibold uppercase tracking-wide text-ink-muted">Left logo</p>
                        @if (filled($institute->brand_attendance_sheet_logo_path))
                            <div class="mt-3 flex flex-wrap items-center gap-4">
                                <img src="{{ \App\Support\StoredPublicPath::url($institute->brand_attendance_sheet_logo_path) }}" alt="" class="h-12 w-auto max-w-[12rem] object-contain rounded-lg border border-border bg-white p-1">
                                <label class="flex items-center gap-2 text-sm text-ink">
                                    <input type="checkbox" name="remove_attendance_sheet_logo" value="1" class="rounded border-border">
                                    Remove left logo
                                </label>
                            </div>
                        @endif
                        <input type="file" name="attendance_sheet_logo" accept="image/*" class="mt-3 block w-full text-sm text-ink-muted file:mr-3 file:rounded-lg file:border-0 file:bg-accent file:px-3 file:py-2 file:text-xs file:font-semibold file:text-white">
                        @error('attendance_sheet_logo')
                            <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="rounded-xl border border-border bg-surface-muted/40 p-4">
                        <p class="text-xs font-semibold uppercase tracking-wide text-ink-muted">Right logo</p>
                        @if (filled($institute->brand_attendance_sheet_logo_right_path))
                            <div class="mt-3 flex flex-wrap items-center gap-4">
                                <img src="{{ \App\Support\StoredPublicPath::url($institute->brand_attendance_sheet_logo_right_path) }}" alt="" class="h-12 w-auto max-w-[12rem] object-contain rounded-lg border border-border bg-white p-1">
                                <label class="flex items-center gap-2 text-sm text-ink">
                                    <input type="checkbox" name="remove_attendance_sheet_logo_right" value="1" class="rounded border-border">
                                    Remove right logo
                                </label>
                            </div>
                        @endif
                        <input type="file" name="attendance_sheet_logo_right" accept="image/*" class="mt-3 block w-full text-sm text-ink-muted file:mr-3 file:rounded-lg file:border-0 file:bg-accent file:px-3 file:py-2 file:text-xs file:font-semibold file:text-white">
                        @error('attendance_sheet_logo_right')
                            <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </x-lms.data-shell>

            <x-lms.data-shell title="Library logos">
                <p class="mb-4 text-sm text-ink-muted">Separate logos for the two library catalogs shown on admin and librarian library screens. If empty, the header logo is used as a fallback.</p>
                <div class="space-y-4">
                    <div class="rounded-xl border border-border bg-surface-muted/40 p-4">
                        <p class="text-xs font-semibold uppercase tracking-wide text-ink-muted">Premier Law College library</p>
                        @if (filled($institute->brand_library_premier_logo_path))
                            <div class="mt-3 flex flex-wrap items-center gap-4">
                                <img src="{{ \App\Support\StoredPublicPath::url($institute->brand_library_premier_logo_path) }}" alt="" class="h-14 w-auto max-w-[12rem] object-contain rounded-lg border border-border bg-white p-1">
                                <label class="flex items-center gap-2 text-sm text-ink">
                                    <input type="checkbox" name="remove_library_premier_logo" value="1" class="rounded border-border">
                                    Remove logo
                                </label>
                            </div>
                        @endif
                        <input type="file" name="library_premier_logo" accept="image/*" class="mt-3 block w-full text-sm text-ink-muted file:mr-3 file:rounded-lg file:border-0 file:bg-accent file:px-3 file:py-2 file:text-xs file:font-semibold file:text-white">
                        @error('library_premier_logo')
                            <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="rounded-xl border border-border bg-surface-muted/40 p-4">
                        <p class="text-xs font-semibold uppercase tracking-wide text-ink-muted">Global Premier Law College library</p>
                        @if (filled($institute->brand_library_global_logo_path))
                            <div class="mt-3 flex flex-wrap items-center gap-4">
                                <img src="{{ \App\Support\StoredPublicPath::url($institute->brand_library_global_logo_path) }}" alt="" class="h-14 w-auto max-w-[12rem] object-contain rounded-lg border border-border bg-white p-1">
                                <label class="flex items-center gap-2 text-sm text-ink">
                                    <input type="checkbox" name="remove_library_global_logo" value="1" class="rounded border-border">
                                    Remove logo
                                </label>
                            </div>
                        @endif
                        <input type="file" name="library_global_logo" accept="image/*" class="mt-3 block w-full text-sm text-ink-muted file:mr-3 file:rounded-lg file:border-0 file:bg-accent file:px-3 file:py-2 file:text-xs file:font-semibold file:text-white">
                        @error('library_global_logo')
                            <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </x-lms.data-shell>

            <x-lms.data-shell title="Fee receipt logos &amp; stamp">
                <p class="mb-4 text-sm text-ink-muted">Upload the logo shown on the printed fee receipt. Leave empty to use the default GPLC crest. An optional stamp image may appear on the receipt.</p>
                <div class="space-y-4">
                    <div class="rounded-xl border border-border bg-surface-muted/40 p-4">
                        <p class="text-xs font-semibold uppercase tracking-wide text-ink-muted">Receipt logo</p>
                        <p class="mt-1 text-xs text-ink-muted">Shown on the fee receipt preview and print. Leave empty to use the default GPLC crest.</p>
                        @if (filled($receiptLogoUrl ?? null))
                            <div class="mt-3 flex flex-wrap items-center gap-4">
                                <img src="{{ $receiptLogoUrl }}" alt="Fee receipt logo" class="h-16 w-auto max-w-[8rem] object-contain rounded-lg border border-border bg-white p-1">
                                @if (filled($institute->brand_receipt_logo_path))
                                    <label class="flex items-center gap-2 text-sm text-ink">
                                        <input type="checkbox" name="remove_receipt_logo" value="1" class="rounded border-border">
                                        Remove receipt logo
                                    </label>
                                @endif
                            </div>
                        @endif
                        <input type="file" name="receipt_logo" accept="image/*" class="mt-3 block w-full text-sm text-ink-muted file:mr-3 file:rounded-lg file:border-0 file:bg-accent file:px-3 file:py-2 file:text-xs file:font-semibold file:text-white">
                        @error('receipt_logo')
                            <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="rounded-xl border border-border bg-surface-muted/40 p-4">
                        <p class="text-xs font-semibold uppercase tracking-wide text-ink-muted">Right corner logo</p>
                        @if (filled($institute->brand_receipt_logo_right_path))
                            <div class="mt-3 flex flex-wrap items-center gap-4">
                                <img src="{{ \App\Support\StoredPublicPath::url($institute->brand_receipt_logo_right_path) }}" alt="" class="h-16 w-auto max-w-[14rem] object-contain rounded-lg border border-border bg-white p-1">
                                <label class="flex items-center gap-2 text-sm text-ink">
                                    <input type="checkbox" name="remove_receipt_logo_right" value="1" class="rounded border-border">
                                    Remove right logo
                                </label>
                            </div>
                        @endif
                        <input type="file" name="receipt_logo_right" accept="image/*" class="mt-3 block w-full text-sm text-ink-muted file:mr-3 file:rounded-lg file:border-0 file:bg-accent file:px-3 file:py-2 file:text-xs file:font-semibold file:text-white">
                        @error('receipt_logo_right')
                            <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="rounded-xl border border-border bg-surface-muted/40 p-4">
                        <p class="text-xs font-semibold uppercase tracking-wide text-ink-muted">Authorized signature stamp (optional)</p>
                        @if (filled($institute->brand_receipt_stamp_path))
                            <div class="mt-3 flex flex-wrap items-center gap-4">
                                <img src="{{ \App\Support\StoredPublicPath::url($institute->brand_receipt_stamp_path) }}" alt="" class="h-16 w-auto max-w-[10rem] object-contain rounded-lg border border-border bg-white p-1">
                                <label class="flex items-center gap-2 text-sm text-ink">
                                    <input type="checkbox" name="remove_receipt_stamp" value="1" class="rounded border-border">
                                    Remove receipt stamp
                                </label>
                            </div>
                        @endif
                        <input type="file" name="receipt_stamp" accept="image/*" class="mt-3 block w-full text-sm text-ink-muted file:mr-3 file:rounded-lg file:border-0 file:bg-accent file:px-3 file:py-2 file:text-xs file:font-semibold file:text-white">
                        @error('receipt_stamp')
                            <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </x-lms.data-shell>

            <x-lms.data-shell title="Enrollment slip QR codes &amp; contact footer">
                <p class="mb-4 text-sm text-ink-muted">Enter links to auto-generate QR codes for the enrollment slip. Upload a small square icon to show in the center of each QR. You can still upload a ready-made QR image instead when no link is set.</p>
                <div class="grid gap-6 lg:grid-cols-2">
                    <div class="space-y-4">
                        <div class="rounded-xl border border-border bg-surface-muted/40 p-4">
                            <p class="text-xs font-semibold uppercase tracking-wide text-ink-muted">LMS QR code</p>
                            <label class="mt-3 block">
                                <span class="mb-1 block text-xs font-medium text-ink-muted">LMS link</span>
                                <input type="url" name="lms_qr_url" value="{{ old('lms_qr_url', $institute->brand_lms_qr_url) }}" maxlength="512" placeholder="https://yoursite.edu.pk/?portal=student" class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm shadow-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20">
                                @error('lms_qr_url')
                                    <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </label>
                            <div class="mt-3">
                                <span class="mb-1 block text-xs font-medium text-ink-muted">Center icon (optional)</span>
                                @if (filled($institute->brand_lms_qr_icon_path))
                                    <div class="mb-2 flex flex-wrap items-center gap-4">
                                        <img src="{{ \App\Support\StoredPublicPath::url($institute->brand_lms_qr_icon_path) }}" alt="" class="h-12 w-12 rounded-lg border border-border bg-white object-contain p-1">
                                        <label class="flex items-center gap-2 text-sm text-ink">
                                            <input type="checkbox" name="remove_lms_qr_icon" value="1" class="rounded border-border">
                                            Remove center icon
                                        </label>
                                    </div>
                                @endif
                                <input type="file" name="lms_qr_icon" accept="image/*" class="block w-full text-sm text-ink-muted file:mr-3 file:rounded-lg file:border-0 file:bg-accent file:px-3 file:py-2 file:text-xs file:font-semibold file:text-white">
                                @error('lms_qr_icon')
                                    <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                            @if (filled($institute->brand_lms_qr_url))
                                <div class="mt-4 flex flex-col items-center rounded-lg border border-dashed border-border bg-white p-3">
                                    <img src="{{ \App\Support\InstituteBranding::enrollmentSlipLmsQrDataUrl() }}" alt="LMS QR preview" class="h-28 w-28 object-contain">
                                    <p class="mt-2 text-[11px] font-medium text-ink-muted">Generated preview</p>
                                </div>
                            @endif
                            <div class="mt-4 border-t border-border/70 pt-4">
                                <span class="mb-1 block text-xs font-medium text-ink-muted">Or upload ready-made QR image</span>
                                @if (filled($institute->brand_lms_qr_path))
                                    <div class="mb-2 flex flex-wrap items-center gap-4">
                                        <img src="{{ \App\Support\StoredPublicPath::url($institute->brand_lms_qr_path) }}" alt="" class="h-24 w-24 rounded-lg border border-border bg-white object-contain p-1">
                                        <label class="flex items-center gap-2 text-sm text-ink">
                                            <input type="checkbox" name="remove_lms_qr" value="1" class="rounded border-border">
                                            Remove uploaded QR
                                        </label>
                                    </div>
                                @endif
                                <input type="file" name="lms_qr" accept="image/*" class="block w-full text-sm text-ink-muted file:mr-3 file:rounded-lg file:border-0 file:bg-accent file:px-3 file:py-2 file:text-xs file:font-semibold file:text-white">
                                @error('lms_qr')
                                    <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                        <div class="rounded-xl border border-border bg-surface-muted/40 p-4">
                            <p class="text-xs font-semibold uppercase tracking-wide text-ink-muted">WhatsApp channel QR code</p>
                            <label class="mt-3 block">
                                <span class="mb-1 block text-xs font-medium text-ink-muted">WhatsApp channel link</span>
                                <input type="url" name="whatsapp_channel_qr_url" value="{{ old('whatsapp_channel_qr_url', $institute->brand_whatsapp_channel_qr_url) }}" maxlength="512" placeholder="https://whatsapp.com/channel/..." class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm shadow-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20">
                                @error('whatsapp_channel_qr_url')
                                    <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </label>
                            <div class="mt-3">
                                <span class="mb-1 block text-xs font-medium text-ink-muted">Center icon (optional)</span>
                                @if (filled($institute->brand_whatsapp_channel_qr_icon_path))
                                    <div class="mb-2 flex flex-wrap items-center gap-4">
                                        <img src="{{ \App\Support\StoredPublicPath::url($institute->brand_whatsapp_channel_qr_icon_path) }}" alt="" class="h-12 w-12 rounded-lg border border-border bg-white object-contain p-1">
                                        <label class="flex items-center gap-2 text-sm text-ink">
                                            <input type="checkbox" name="remove_whatsapp_channel_qr_icon" value="1" class="rounded border-border">
                                            Remove center icon
                                        </label>
                                    </div>
                                @endif
                                <input type="file" name="whatsapp_channel_qr_icon" accept="image/*" class="block w-full text-sm text-ink-muted file:mr-3 file:rounded-lg file:border-0 file:bg-accent file:px-3 file:py-2 file:text-xs file:font-semibold file:text-white">
                                @error('whatsapp_channel_qr_icon')
                                    <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                            @if (filled($institute->brand_whatsapp_channel_qr_url))
                                <div class="mt-4 flex flex-col items-center rounded-lg border border-dashed border-border bg-white p-3">
                                    <img src="{{ \App\Support\InstituteBranding::enrollmentSlipWhatsappQrDataUrl() }}" alt="WhatsApp QR preview" class="h-28 w-28 object-contain">
                                    <p class="mt-2 text-[11px] font-medium text-ink-muted">Generated preview</p>
                                </div>
                            @endif
                            <div class="mt-4 border-t border-border/70 pt-4">
                                <span class="mb-1 block text-xs font-medium text-ink-muted">Or upload ready-made QR image</span>
                                @if (filled($institute->brand_whatsapp_channel_qr_path))
                                    <div class="mb-2 flex flex-wrap items-center gap-4">
                                        <img src="{{ \App\Support\StoredPublicPath::url($institute->brand_whatsapp_channel_qr_path) }}" alt="" class="h-24 w-24 rounded-lg border border-border bg-white object-contain p-1">
                                        <label class="flex items-center gap-2 text-sm text-ink">
                                            <input type="checkbox" name="remove_whatsapp_channel_qr" value="1" class="rounded border-border">
                                            Remove uploaded QR
                                        </label>
                                    </div>
                                @endif
                                <input type="file" name="whatsapp_channel_qr" accept="image/*" class="block w-full text-sm text-ink-muted file:mr-3 file:rounded-lg file:border-0 file:bg-accent file:px-3 file:py-2 file:text-xs file:font-semibold file:text-white">
                                @error('whatsapp_channel_qr')
                                    <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </div>
                    <div class="space-y-4">
                        <label class="block">
                            <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Phone number</span>
                            <input type="text" name="brand_contact_phone" value="{{ old('brand_contact_phone', $institute->brand_contact_phone) }}" maxlength="64" placeholder="+92 333 8133 800" class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm shadow-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20">
                            @error('brand_contact_phone')
                                <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </label>
                        <label class="block">
                            <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Website</span>
                            <input type="text" name="brand_contact_website" value="{{ old('brand_contact_website', $institute->brand_contact_website) }}" maxlength="255" placeholder="plcg.edu.pk" class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm shadow-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20">
                            @error('brand_contact_website')
                                <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </label>
                        <label class="block">
                            <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Email</span>
                            <input type="email" name="brand_contact_email" value="{{ old('brand_contact_email', $institute->brand_contact_email) }}" maxlength="255" placeholder="info@plcg.edu.pk" class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm shadow-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20">
                            @error('brand_contact_email')
                                <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </label>
                    </div>
                </div>
            </x-lms.data-shell>

            <x-lms.data-shell title="Interview sheet totals">
                <p class="mb-4 text-sm text-ink-muted">Set maximum marks for each subject. These appear on enquiry forms and printed interview sheets as labels like <span class="font-medium text-ink">Inter (1100)</span>.</p>
                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="block">
                        <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">Inter total marks</span>
                        <input type="text" name="interview_sheet_inter_total" value="{{ old('interview_sheet_inter_total', $institute->interview_sheet_inter_total) }}" maxlength="16" inputmode="numeric" placeholder="e.g. 1100" class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm shadow-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20">
                        @error('interview_sheet_inter_total')
                            <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </label>
                    <label class="block">
                        <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">English-I total marks</span>
                        <input type="text" name="interview_sheet_english_i_total" value="{{ old('interview_sheet_english_i_total', $institute->interview_sheet_english_i_total) }}" maxlength="16" inputmode="numeric" placeholder="e.g. 200" class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm shadow-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20">
                        @error('interview_sheet_english_i_total')
                            <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </label>
                    <label class="block">
                        <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">English-II total marks</span>
                        <input type="text" name="interview_sheet_english_ii_total" value="{{ old('interview_sheet_english_ii_total', $institute->interview_sheet_english_ii_total) }}" maxlength="16" inputmode="numeric" placeholder="e.g. 200" class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm shadow-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20">
                        @error('interview_sheet_english_ii_total')
                            <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </label>
                    <label class="block">
                        <span class="mb-1 block text-xs font-semibold uppercase tracking-wide text-ink-muted">LAT total marks</span>
                        <input type="text" name="interview_sheet_lat_total" value="{{ old('interview_sheet_lat_total', $institute->interview_sheet_lat_total) }}" maxlength="16" inputmode="numeric" placeholder="e.g. 100" class="w-full rounded-xl border border-border bg-surface px-3 py-2 text-sm shadow-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20">
                        @error('interview_sheet_lat_total')
                            <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </label>
                </div>
            </x-lms.data-shell>
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <x-lms.data-shell title="Bank challan logo &amp; stamp">
                <div class="space-y-4">
                    <div class="rounded-xl border border-border bg-surface-muted/40 p-4">
                        @if (filled($institute->brand_challan_logo_path))
                            <div class="mt-3 flex flex-wrap items-center gap-4">
                                <img src="{{ \App\Support\StoredPublicPath::url($institute->brand_challan_logo_path) }}" alt="" class="h-16 w-auto max-w-[14rem] object-contain rounded-lg border border-border bg-white p-1">
                                <label class="flex items-center gap-2 text-sm text-ink">
                                    <input type="checkbox" name="remove_challan_logo" value="1" class="rounded border-border">
                                    Remove challan logo
                                </label>
                            </div>
                        @endif
                        <input type="file" name="challan_logo" accept="image/*" class="mt-3 block w-full text-sm text-ink-muted file:mr-3 file:rounded-lg file:border-0 file:bg-accent file:px-3 file:py-2 file:text-xs file:font-semibold file:text-white">
                        @error('challan_logo')
                            <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="rounded-xl border border-border bg-surface-muted/40 p-4">
                        @if (filled($institute->brand_challan_stamp_path))
                            <div class="mt-3 flex flex-wrap items-center gap-4">
                                <img src="{{ \App\Support\StoredPublicPath::url($institute->brand_challan_stamp_path) }}" alt="" class="h-16 w-auto max-w-[10rem] object-contain rounded-lg border border-border bg-white p-1">
                                <label class="flex items-center gap-2 text-sm text-ink">
                                    <input type="checkbox" name="remove_challan_stamp" value="1" class="rounded border-border">
                                    Remove challan stamp
                                </label>
                            </div>
                        @endif
                        <input type="file" name="challan_stamp" accept="image/*" class="mt-3 block w-full text-sm text-ink-muted file:mr-3 file:rounded-lg file:border-0 file:bg-accent file:px-3 file:py-2 file:text-xs file:font-semibold file:text-white">
                        @error('challan_stamp')
                            <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </x-lms.data-shell>

            <x-lms.data-shell title="Featured dashboard video (YouTube)">
                @php
                    $featuredYoutubeId = $institute->dashboard_youtube_video_id;
                    $featuredYoutubeUrl = filled($featuredYoutubeId)
                        ? \App\Support\YoutubeVideo::watchUrl((string) $featuredYoutubeId)
                        : old('dashboard_youtube_url', '');
                @endphp
                @if (filled($featuredYoutubeId))
                    <div class="mb-4 overflow-hidden rounded-xl border border-border bg-black">
                        <div class="aspect-video max-h-48 w-full">
                            <iframe
                                class="h-full w-full"
                                src="{{ \App\Support\InstituteBranding::dashboardYoutubeEmbedUrl() }}"
                                title="Featured video preview"
                                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                                allowfullscreen
                            ></iframe>
                        </div>
                    </div>
                    <label class="mb-4 flex items-center gap-2 text-sm text-ink">
                        <input type="checkbox" name="remove_dashboard_youtube" value="1" class="rounded border-border">
                        Remove featured YouTube video
                    </label>
                @endif
                <label class="block">
                    <span class="mb-1.5 block text-xs font-semibold text-ink-muted">YouTube link</span>
                    <input
                        type="url"
                        name="dashboard_youtube_url"
                        value="{{ $featuredYoutubeUrl }}"
                        maxlength="512"
                        placeholder="https://www.youtube.com/watch?v=..."
                        class="w-full rounded-xl border border-border bg-surface px-3 py-2.5 text-sm shadow-sm outline-none focus:border-accent focus:ring-2 focus:ring-accent/20"
                    />
                </label>
                @error('dashboard_youtube_url')
                    <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                @enderror
                @if (filled($institute->dashboard_video_path))
                    <div class="mt-3 overflow-hidden rounded-xl border border-border bg-black">
                        <video class="aspect-[21/9] w-full max-h-32 object-cover" src="{{ \App\Support\InstituteBranding::dashboardVideoUrl() }}" controls playsinline preload="metadata"></video>
                    </div>
                    <label class="mt-3 flex items-center gap-2 text-sm text-ink">
                        <input type="checkbox" name="remove_dashboard_video" value="1" class="rounded border-border">
                        Remove uploaded fallback video
                    </label>
                @endif
                <input type="file" name="dashboard_video" accept="video/mp4,video/webm" class="mt-3 block w-full text-sm text-ink-muted file:mr-3 file:rounded-lg file:border-0 file:bg-accent file:px-3 file:py-2 file:text-xs file:font-semibold file:text-white">
                @error('dashboard_video')
                    <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                @enderror
            </x-lms.data-shell>

            <x-lms.data-shell title="Storage">
            </x-lms.data-shell>
        </div>

        <div class="grid gap-6 lg:grid-cols-1">
            <x-lms.data-shell title="Academic year">
            </x-lms.data-shell>
        </div>

        <div class="flex flex-wrap gap-3">
            <button type="submit" class="rounded-xl bg-accent px-5 py-2.5 text-sm font-semibold text-white shadow-card transition hover:bg-accent-hover">
                Save branding
            </button>
        </div>
    </form>
@endsection