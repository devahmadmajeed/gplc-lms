{{-- Screen preview spacing around printable pages; print layout unchanged. --}}
@if ($wrap ?? true)
<style>
@endif
    @media screen {
        html body {
            padding: 1.5rem 2rem 2.5rem !important;
            box-sizing: border-box;
        }

        /*
         * Pad outside the designed page width so fixed-mm tables stay inside.
         * Print CSS keeps its own padding/box-sizing.
         */
        .sheet-page {
            margin-left: auto !important;
            margin-right: auto !important;
            margin-bottom: 1.5rem !important;
            padding: 8mm !important;
            box-sizing: content-box !important;
        }

        .receipt-page,
        .challan-page,
        .challan-print-root,
        .slip,
        .ledger-sheet {
            margin-left: auto !important;
            margin-right: auto !important;
            margin-bottom: 1.5rem !important;
        }
    }
@if ($wrap ?? true)
</style>
@endif
