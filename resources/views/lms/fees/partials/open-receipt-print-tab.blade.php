@if (session('open_receipt_print_url'))
    @php
        $printUrl = session('open_receipt_print_url');
    @endphp
    <div class="mb-6 rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-900">
        <a
            href="{{ $printUrl }}"
            target="_blank"
            rel="noopener noreferrer"
            class="font-semibold text-blue-900 underline decoration-blue-400 underline-offset-2 hover:text-blue-950"
        >Open receipt print</a>
        <span class="text-blue-800/80"> (if a new tab did not open automatically)</span>
    </div>
    @push('scripts')
    <script>
    (() => {
        const url = @json($printUrl);
        if (url) {
            window.open(url, '_blank', 'noopener,noreferrer');
        }
    })();
    </script>
    @endpush
@endif
