(function () {
    var toggle = document.getElementById('site-menu-toggle');
    var panel = document.getElementById('site-menu-panel');

    if (!toggle || !panel) {
        return;
    }

    function setOpen(isOpen) {
        panel.classList.toggle('is-open', isOpen);
        toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    }

    toggle.addEventListener('click', function () {
        setOpen(!panel.classList.contains('is-open'));
    });

    // Escape closes the menu and puts focus back on its button.
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && panel.classList.contains('is-open')) {
            setOpen(false);
            toggle.focus();
        }
    });

    // A tap outside the menu closes it.
    document.addEventListener('click', function (event) {
        if (panel.classList.contains('is-open') && !panel.contains(event.target) && !toggle.contains(event.target)) {
            setOpen(false);
        }
    });
})();
