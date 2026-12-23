// Upload page: the "Ready to post?" checklist, a warning before leaving with
// unsaved work, and Ctrl/Cmd + Enter to publish.
(function () {
    const form = document.getElementById('upload-form');
    const checklist = document.getElementById('upload-checklist');

    if (!form || !checklist) {
        return;
    }

    const list = document.getElementById('upload-images-list');
    const title = document.getElementById('title');
    const alt = document.getElementById('alt_text');
    const chips = document.getElementById('tag-input-chips');
    const ratingState = document.getElementById('upload-check-rating');
    const publishButton = document.getElementById('upload-publish-button');
    const isMac = /Mac|iPhone|iPad/.test(navigator.platform || navigator.userAgent);

    if (isMac) {
        const key = form.querySelector('.upload-publish-note kbd');
        if (key) {
            key.textContent = '⌘';
        }
    }

    const counts = {
        files: () => (list ? list.querySelectorAll('.additional-images-item').length : 0),
        title: () => (title && title.value.trim() !== '' ? 1 : 0),
        tags: () => (chips ? chips.querySelectorAll('.tag-chip').length : 0),
        alt: () => (alt && alt.value.trim() !== '' ? 1 : 0),
    };

    const labels = {
        files: (n) => (n === 0 ? null : `${n} ${n === 1 ? 'file' : 'files'}`),
        tags: (n) => (n === 0 ? null : `${n} added`),
    };

    function update() {
        Object.entries(counts).forEach(([key, count]) => {
            const item = checklist.querySelector(`[data-check="${key}"]`);
            if (!item) {
                return;
            }

            const n = count();
            const state = item.querySelector('.upload-check-state');
            item.classList.toggle('is-done', n > 0);

            if (state) {
                const done = labels[key] ? labels[key](n) : 'Added';
                state.textContent = n > 0 ? done : (item.dataset.required ? 'Required' : 'Optional');
            }
        });

        const nsfw = form.querySelector('input[name="is_nsfw"]:checked');
        if (ratingState) {
            ratingState.textContent = nsfw && nsfw.value === '1' ? 'NSFW' : 'SFW';
        }
    }

    // Unsaved work: anything typed, picked or dropped.
    let dirty = false;
    let submitting = false;

    const markDirty = () => {
        dirty = true;
        update();
    };

    form.addEventListener('input', markDirty);
    form.addEventListener('change', markDirty);

    [list, chips].forEach((node) => {
        if (node) {
            new MutationObserver(markDirty).observe(node, { childList: true, subtree: true });
        }
    });

    form.addEventListener('submit', () => {
        submitting = true;
    });

    // The upload script turns the buttons back on when an upload fails.
    if (publishButton) {
        new MutationObserver(() => {
            if (!publishButton.disabled) {
                submitting = false;
            }
        }).observe(publishButton, { attributes: true, attributeFilter: ['disabled'] });
    }

    window.addEventListener('beforeunload', (event) => {
        if (dirty && !submitting) {
            event.preventDefault();
            event.returnValue = '';
        }
    });

    form.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && (event.metaKey || event.ctrlKey) && publishButton && !publishButton.disabled) {
            event.preventDefault();
            // A click, so the scripts see which button sent the form.
            publishButton.click();
        }
    });

    update();
    // The tag script can add chips (old input) after this runs.
    window.addEventListener('load', () => {
        update();
        dirty = false;
    });
})();
