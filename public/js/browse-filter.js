// Tags, Artists and Parodies pages: narrows the list as you type and hides letters left empty.
(() => {
    const input = document.getElementById('browse-filter');
    const panel = document.getElementById('browse-panel');
    if (!input || !panel) {
        return;
    }

    const letters = document.getElementById('browse-letters');
    const empty = document.getElementById('browse-filter-empty');
    const groups = [...panel.querySelectorAll('[data-browse-group]')];

    const apply = () => {
        const term = input.value.trim().toLowerCase().replace(/\s+/g, ' ');
        let anyMatch = false;

        groups.forEach((group) => {
            let groupMatch = false;
            group.querySelectorAll('[data-browse-name]').forEach((item) => {
                const match = item.dataset.browseName.toLowerCase().includes(term);
                item.hidden = !match;
                groupMatch ||= match;
            });
            group.hidden = !groupMatch;
            anyMatch ||= groupMatch;
        });

        empty.hidden = anyMatch;
        if (letters) {
            letters.hidden = term !== '';
        }
    };

    input.hidden = false;
    input.addEventListener('input', apply);
    // Browsers may restore the typed text on back navigation.
    window.addEventListener('pageshow', apply);
})();
