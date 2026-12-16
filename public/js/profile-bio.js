// Profile bio: clamp to a few lines, with "Read more" only when it overflows.
(function () {
    document.querySelectorAll('[data-profile-bio]').forEach(function (bio) {
        const text = bio.querySelector('.profile-masthead-bio-text');
        const toggle = bio.querySelector('.profile-masthead-bio-toggle');

        if (!text || !toggle) {
            return;
        }

        function update() {
            if (bio.classList.contains('is-expanded')) {
                return;
            }

            toggle.hidden = text.scrollHeight <= text.clientHeight + 1;
        }

        toggle.addEventListener('click', function () {
            const expanded = bio.classList.toggle('is-expanded');
            toggle.setAttribute('aria-expanded', expanded ? 'true' : 'false');
            toggle.textContent = expanded ? 'Show less' : 'Read more';
        });

        update();
        window.addEventListener('resize', update);
    });
})();

// Profile tabs scroll sideways on phones: bring the current tab into view,
// and fade whichever edge still has more tabs past it.
(function () {
    const bar = document.querySelector('.profile-masthead + .user-profile-tabs');

    if (!bar) {
        return;
    }

    const active = bar.querySelector('.user-profile-tab.active');

    if (active && bar.scrollWidth > bar.clientWidth) {
        bar.scrollLeft = active.offsetLeft - (bar.clientWidth - active.offsetWidth) / 2;
    }

    function edges() {
        bar.classList.toggle('has-more-start', bar.scrollLeft > 4);
        bar.classList.toggle('has-more-end', bar.scrollLeft + bar.clientWidth < bar.scrollWidth - 4);
    }

    edges();
    bar.addEventListener('scroll', edges, { passive: true });
    window.addEventListener('resize', edges);
})();
