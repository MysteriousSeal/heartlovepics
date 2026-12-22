(function () {
    var subheader = document.getElementById('site-subheader');

    if (!subheader) {
        return;
    }

    function syncSubheaderHeight() {
        document.documentElement.style.setProperty(
            '--site-subheader-height',
            subheader.offsetHeight + 'px'
        );
    }

    syncSubheaderHeight();

    // Once the masthead has scrolled away, the sticky bar casts a soft shadow.
    var header = document.querySelector('.site-header');

    function syncStuck() {
        subheader.classList.toggle('is-stuck', !!header && window.scrollY > header.offsetHeight);
    }

    syncStuck();
    window.addEventListener('scroll', syncStuck, { passive: true });

    // "/" jumps to the search field, unless you're typing somewhere already.
    document.addEventListener('keydown', function (event) {
        if (event.key !== '/' || event.ctrlKey || event.metaKey || event.altKey) {
            return;
        }

        var target = event.target;

        if (target && (target.isContentEditable || /^(input|textarea|select)$/i.test(target.tagName))) {
            return;
        }

        var search = document.getElementById('gallery-search-input-desktop');

        if (search && search.offsetParent !== null) {
            event.preventDefault();
            search.focus();
            search.select();
        }
    });

    if (typeof ResizeObserver !== 'undefined') {
        new ResizeObserver(syncSubheaderHeight).observe(subheader);
    } else {
        window.addEventListener('resize', syncSubheaderHeight);
    }
})();