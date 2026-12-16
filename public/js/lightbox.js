(function () {
    const lightbox = document.getElementById('image-lightbox');

    if (!lightbox) {
        return;
    }

    const lightboxImg = document.getElementById('image-lightbox-img');
    const closeButton = document.getElementById('image-lightbox-close');
    const prevButton = document.getElementById('image-lightbox-prev');
    const nextButton = document.getElementById('image-lightbox-next');
    const counter = document.getElementById('image-lightbox-counter');
    const stage = document.getElementById('image-lightbox-stage');
    const zoomButton = document.getElementById('image-lightbox-zoom');
    let zoomed = false;
    /** @type {{ x: number, y: number, left: number, top: number, moved: boolean } | null} */
    let pan = null;
    let suppressClick = false;
    let activeTrigger = null;
    // Focus goes back to the image on close either way; the focus ring is only
    // wanted when the viewer was opened from the keyboard.
    let openedWithKeyboard = false;
    /** @type {{ src: string, alt: string }[]} */
    let items = [];
    let currentIndex = 0;

    function isOpen() {
        return !lightbox.classList.contains('hidden');
    }

    function collectGalleryItems() {
        const thumbs = document.querySelectorAll('.image-detail-gallery-thumb[data-full-src]');

        if (thumbs.length > 0) {
            return Array.from(thumbs).map(function (thumb) {
                return {
                    src: thumb.dataset.fullSrc,
                    alt: thumb.dataset.fullAlt || '',
                };
            });
        }

        return [];
    }

    // Zoom to full resolution (at least twice the fitted size), keeping the
    // point under the cursor (or the centre) where it was.
    function zoomIn(clientX, clientY) {
        if (zoomed || !lightboxImg.naturalWidth) {
            return;
        }

        const rect = lightboxImg.getBoundingClientRect();
        const pointX = clientX ?? rect.left + rect.width / 2;
        const pointY = clientY ?? rect.top + rect.height / 2;
        const fractionX = (pointX - rect.left) / rect.width;
        const fractionY = (pointY - rect.top) / rect.height;
        const width = Math.round(Math.max(lightboxImg.naturalWidth, rect.width * 2));
        const height = width * (rect.height / rect.width);

        zoomed = true;
        lightbox.classList.add('is-zoomed');
        lightboxImg.style.width = width + 'px';
        setZoomButton();

        stage.scrollLeft = lightboxImg.offsetLeft + fractionX * width - pointX;
        stage.scrollTop = lightboxImg.offsetTop + fractionY * height - pointY;
    }

    function zoomOut() {
        if (!zoomed) {
            return;
        }

        zoomed = false;
        pan = null;
        lightbox.classList.remove('is-zoomed', 'is-panning');
        lightboxImg.style.width = '';
        setZoomButton();
    }

    function setZoomButton() {
        if (!zoomButton) {
            return;
        }

        zoomButton.setAttribute('aria-pressed', zoomed ? 'true' : 'false');
        zoomButton.setAttribute('aria-label', zoomed ? 'Zoom out' : 'Zoom in');
    }

    function showItem(index) {
        if (items.length === 0) {
            return;
        }

        zoomOut();

        currentIndex = (index + items.length) % items.length;
        const item = items[currentIndex];

        lightboxImg.src = item.src;
        lightboxImg.alt = item.alt || '';

        if (counter) {
            if (items.length > 1) {
                counter.hidden = false;
                counter.textContent = (currentIndex + 1) + ' / ' + items.length;
            } else {
                counter.hidden = true;
                counter.textContent = '';
            }
        }

        updateNavVisibility();
    }

    function updateNavVisibility() {
        const multi = items.length > 1;

        if (prevButton) {
            prevButton.hidden = !multi;
        }

        if (nextButton) {
            nextButton.hidden = !multi;
        }
    }

    function openLightbox(trigger) {
        const src = trigger.dataset.lightboxSrc;

        if (!src || trigger.classList.contains('is-nsfw')) {
            return;
        }

        activeTrigger = trigger;
        items = collectGalleryItems();

        if (items.length === 0) {
            items = [{
                src: src,
                alt: trigger.dataset.lightboxAlt || '',
            }];
        }

        const matchIndex = items.findIndex(function (item) {
            return item.src === src;
        });

        currentIndex = matchIndex >= 0 ? matchIndex : 0;
        showItem(currentIndex);

        lightbox.classList.remove('hidden');
        lightbox.setAttribute('aria-hidden', 'false');
        document.body.classList.add('modal-open');
        closeButton.focus();
    }

    function closeLightbox() {
        zoomOut();
        lightbox.classList.add('hidden');
        lightbox.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('modal-open');
        lightboxImg.src = '';
        items = [];
        currentIndex = 0;

        if (counter) {
            counter.hidden = true;
            counter.textContent = '';
        }

        updateNavVisibility();
        if (activeTrigger) {
            if (!openedWithKeyboard) {
                const trigger = activeTrigger;
                trigger.classList.add('is-focus-quiet');
                trigger.addEventListener('blur', function () {
                    trigger.classList.remove('is-focus-quiet');
                }, { once: true });
            }

            activeTrigger.focus({ preventScroll: true });
        }

        activeTrigger = null;
    }

    function goPrev() {
        if (items.length < 2) {
            return;
        }

        showItem(currentIndex - 1);
    }

    function goNext() {
        if (items.length < 2) {
            return;
        }

        showItem(currentIndex + 1);
    }

    document.addEventListener('click', function (event) {
        const trigger = event.target.closest('[data-lightbox-src]');

        if (trigger) {
            // detail === 0: a keyboard "click" (Enter on a button/link).
            openedWithKeyboard = event.detail === 0;
            openLightbox(trigger);
        }
    });

    document.addEventListener('keydown', function (event) {
        if (!isOpen()) {
            if (event.key === 'Enter' || event.key === ' ') {
                const trigger = event.target.closest('[data-lightbox-src]');

                if (trigger) {
                    event.preventDefault();
                    openedWithKeyboard = true;
                    openLightbox(trigger);
                }
            }

            return;
        }

        if (event.key === 'Escape') {
            if (zoomed) {
                zoomOut();
            } else {
                closeLightbox();
            }

            return;
        }

        if (event.key === 'ArrowLeft') {
            event.preventDefault();
            goPrev();
            return;
        }

        if (event.key === 'ArrowRight') {
            event.preventDefault();
            goNext();
        }
    });

    closeButton.addEventListener('click', closeLightbox);

    lightboxImg.addEventListener('click', function (event) {
        if (suppressClick) {
            suppressClick = false;
            return;
        }

        if (zoomed) {
            zoomOut();
        } else {
            zoomIn(event.clientX, event.clientY);
        }
    });

    zoomButton?.addEventListener('click', function () {
        if (zoomed) {
            zoomOut();
        } else {
            zoomIn();
        }
    });

    // Drag to pan with a mouse; touch and trackpads scroll natively.
    stage?.addEventListener('pointerdown', function (event) {
        suppressClick = false;

        if (!zoomed || event.pointerType !== 'mouse' || event.button !== 0) {
            return;
        }

        event.preventDefault();
        pan = { x: event.clientX, y: event.clientY, left: stage.scrollLeft, top: stage.scrollTop, moved: false };
    });

    window.addEventListener('pointermove', function (event) {
        if (!pan) {
            return;
        }

        const dx = event.clientX - pan.x;
        const dy = event.clientY - pan.y;

        if (!pan.moved && Math.abs(dx) + Math.abs(dy) > 4) {
            pan.moved = true;
            lightbox.classList.add('is-panning');
        }

        if (pan.moved) {
            stage.scrollLeft = pan.left - dx;
            stage.scrollTop = pan.top - dy;
        }
    });

    window.addEventListener('pointerup', function () {
        if (!pan) {
            return;
        }

        suppressClick = pan.moved;
        pan = null;
        lightbox.classList.remove('is-panning');
    });
    prevButton?.addEventListener('click', function (event) {
        event.stopPropagation();
        goPrev();
    });
    nextButton?.addEventListener('click', function (event) {
        event.stopPropagation();
        goNext();
    });

    lightbox.querySelectorAll('[data-lightbox-dismiss]').forEach(function (element) {
        element.addEventListener('click', closeLightbox);
    });
})();
