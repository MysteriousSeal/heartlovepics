// Keeps the chosen chart (views, likes…) when switching time range.
(function () {
    const inputs = document.querySelectorAll('.stats-metric-input');
    const links = document.querySelectorAll('.stats-range');

    function sync() {
        const chosen = document.querySelector('.stats-metric-input:checked');
        if (!chosen) {
            return;
        }

        links.forEach((link) => {
            const url = new URL(link.href);
            url.searchParams.set('metric', chosen.value);
            link.href = url.toString();
        });
    }

    inputs.forEach((input) => input.addEventListener('change', sync));
    // The browser can restore an earlier choice when coming back to the page.
    window.addEventListener('pageshow', sync);
})();
