<x-lms.data-shell :title="$title ?? 'Records'">
    <div class="overflow-x-auto">
        <table class="w-full min-w-[560px] text-left text-sm">
            <thead>
                <tr class="border-b border-border text-xs font-semibold uppercase tracking-wider text-ink-muted">
                    <th class="pb-3 pr-4">Reference</th>
                    <th class="pb-3 pr-4">Student</th>
                    <th class="pb-3 pr-4">Amount</th>
                    <th class="pb-3 pr-4">Status</th>
                    <th class="pb-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="text-ink-muted">
                <tr>
                    <td colspan="5" class="py-10 text-center text-sm">Connect your database to list live rows.</td>
                </tr>
            </tbody>
        </table>
    </div>
</x-lms.data-shell>
