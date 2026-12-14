<script>
    (function () {
        const wrap = document.querySelector('.receipt-screen-wrap');
        if (!wrap) {
            return;
        }

        if (document.body.classList.contains('receipt-print-standalone')) {
            return;
        }

        const host = wrap.closest('.lms-receipt-preview-host');
        if (!host) {
            return;
        }

        function fitReceiptPreview() {
            const probe = document.createElement('div');
            probe.style.cssText = 'position:absolute;visibility:hidden;width:210mm;height:297mm;pointer-events:none';
            document.body.appendChild(probe);
            const a4w = probe.offsetWidth;
            const a4h = probe.offsetHeight;
            probe.remove();

            if (!a4w || !a4h) {
                return;
            }

            const screenScale = 0.72;
            const padX = 16;
            const availableW = Math.max(280, host.clientWidth - padX);
            const availableH = Math.max(400, window.innerHeight * 0.75);

            wrap.style.width = '210mm';
            wrap.style.height = '';
            wrap.style.zoom = String(Math.min(
                (availableW / a4w) * 0.96,
                (availableH / a4h) * 0.96,
            ) * screenScale);
            wrap.style.transform = '';
        }

        fitReceiptPreview();
        window.addEventListener('resize', fitReceiptPreview);
    })();
</script>
