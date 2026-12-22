// The account menu under the avatar in the wide header: opens on click,
// closes on Escape, a click outside or Tab out; arrow keys move between items.
(function () {
    var root = document.querySelector('[data-account-menu]');

    if (!root) {
        return;
    }

    var toggle = root.querySelector('.site-account-toggle');
    var menu = root.querySelector('.site-account-menu');

    function items() {
        return Array.prototype.slice.call(menu.querySelectorAll('a, button'));
    }

    function isOpen() {
        return !menu.hidden;
    }

    function open(focusFirst) {
        menu.hidden = false;
        toggle.setAttribute('aria-expanded', 'true');

        if (focusFirst) {
            items()[0].focus();
        }
    }

    function close(returnFocus) {
        if (!isOpen()) {
            return;
        }

        menu.hidden = true;
        toggle.setAttribute('aria-expanded', 'false');

        if (returnFocus) {
            toggle.focus();
        }
    }

    toggle.addEventListener('click', function () {
        isOpen() ? close(false) : open(false);
    });

    toggle.addEventListener('keydown', function (event) {
        if (event.key === 'ArrowDown') {
            event.preventDefault();
            open(true);
        }
    });

    menu.addEventListener('keydown', function (event) {
        var list = items();
        var index = list.indexOf(document.activeElement);

        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            var step = event.key === 'ArrowDown' ? 1 : -1;
            list[(index + step + list.length) % list.length].focus();
        } else if (event.key === 'Home' || event.key === 'End') {
            event.preventDefault();
            list[event.key === 'Home' ? 0 : list.length - 1].focus();
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && isOpen()) {
            close(true);
        }
    });

    document.addEventListener('click', function (event) {
        if (!root.contains(event.target)) {
            close(false);
        }
    });

    root.addEventListener('focusout', function (event) {
        if (event.relatedTarget && !root.contains(event.relatedTarget)) {
            close(false);
        }
    });
})();
