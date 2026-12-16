<script>
    (() => {
        const placeholder = @js(asset('assets/media/no_image.png'));

        function showPlaceholder(image) {
            if (image.src === placeholder) return;
            image.removeAttribute('srcset');
            image.closest('picture')?.querySelectorAll('source').forEach(source => source.removeAttribute('srcset'));
            image.src = placeholder;
        }

        // Capture also covers images inserted later by tables, sliders and upload previews.
        document.addEventListener('error', event => {
            if (event.target instanceof HTMLImageElement) showPlaceholder(event.target);
        }, true);

        document.addEventListener('DOMContentLoaded', () => {
            document.querySelectorAll('img:not([src]):not([srcset])').forEach(image => {
                if (image.getClientRects().length) showPlaceholder(image);
            });
        });
    })();
</script>
