/*
 * Gallery video loops. Each video card carries a short silent clip
 * (.masonry-card-preview, src kept in data-preview-src). Only a few play at
 * once: the ones nearest the middle of the screen (10 on desktop, 1 on touch
 * or narrow screens), plus the card under the mouse. Everything else shows
 * its still poster. Blurred adult posts, reduced motion and data saver never
 * play. Cards added by infinite scroll are picked up automatically.
 */
(function () {
    if (!('IntersectionObserver' in window)) {
        return;
    }

    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const saveData = Boolean(navigator.connection && navigator.connection.saveData);
    const coarsePointer = window.matchMedia('(hover: none), (pointer: coarse)');

    if (saveData) {
        return;
    }

    const visible = new Set();
    const tracked = new WeakSet();
    let hovered = null;
    let frame = 0;

    function maxPlaying() {
        return coarsePointer.matches || window.innerWidth < 768 ? 1 : 10;
    }

    function media(video) {
        return video.closest('.masonry-card-media');
    }

    function canPlay(video) {
        const box = media(video);

        return Boolean(box) && !box.classList.contains('is-nsfw') && video.isConnected;
    }

    function start(video) {
        if (!video.getAttribute('src')) {
            video.src = video.dataset.previewSrc;
        }

        // Some browsers drop the muted attribute when src is set late.
        video.muted = true;

        if (video.paused) {
            const attempt = video.play();

            if (attempt && attempt.catch) {
                attempt.catch(function () {
                    // Autoplay refused (e.g. iOS Low Power Mode): keep the poster.
                    stop(video);
                });
            }
        }
    }

    function stop(video) {
        if (!video.paused) {
            video.pause();
        }

        video.classList.remove('is-playing');
        media(video)?.classList.remove('is-previewing');
    }

    function distanceFromCentre(video) {
        const rect = video.getBoundingClientRect();
        const middle = window.innerHeight / 2;

        return Math.abs(rect.top + rect.height / 2 - middle);
    }

    function update() {
        frame = 0;

        if (reducedMotion.matches || document.hidden) {
            visible.forEach(stop);
            return;
        }

        const chosen = Array.from(visible)
            .filter(canPlay)
            .sort(function (a, b) {
                return distanceFromCentre(a) - distanceFromCentre(b);
            })
            .slice(0, maxPlaying());

        if (hovered && canPlay(hovered) && !chosen.includes(hovered)) {
            chosen.pop();
            chosen.unshift(hovered);
        }

        visible.forEach(function (video) {
            if (!chosen.includes(video)) {
                stop(video);
            }
        });

        chosen.forEach(start);
    }

    function schedule() {
        if (!frame) {
            frame = window.requestAnimationFrame(update);
        }
    }

    const observer = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
            // Count a card as on screen once at least half of it shows.
            if (entry.isIntersecting && entry.intersectionRatio >= 0.5) {
                visible.add(entry.target);
            } else {
                visible.delete(entry.target);
                stop(entry.target);
            }
        });

        schedule();
    }, { threshold: [0, 0.5, 1] });

    function track(video) {
        if (tracked.has(video)) {
            return;
        }

        tracked.add(video);
        observer.observe(video);

        video.addEventListener('playing', function () {
            video.classList.add('is-playing');
            media(video)?.classList.add('is-previewing');
        });

        const card = video.closest('.masonry-card');

        if (card && !coarsePointer.matches) {
            card.addEventListener('mouseenter', function () {
                hovered = video;
                schedule();
            });

            card.addEventListener('mouseleave', function () {
                if (hovered === video) {
                    hovered = null;
                }

                schedule();
            });
        }
    }

    function scan(root) {
        root.querySelectorAll('video.masonry-card-preview').forEach(track);
    }

    scan(document);

    // Infinite scroll appends cards, and the masonry layout moves cards between
    // columns on resize (moving a video pauses it): rescan and re-pick.
    new MutationObserver(function (mutations) {
        let changed = false;

        mutations.forEach(function (mutation) {
            mutation.addedNodes.forEach(function (node) {
                if (node.nodeType === 1) {
                    scan(node);
                    changed = true;
                }
            });
        });

        if (changed) {
            schedule();
        }
    }).observe(document.body, { childList: true, subtree: true });

    window.addEventListener('scroll', schedule, { passive: true });
    window.addEventListener('resize', schedule);
    document.addEventListener('visibilitychange', schedule);
    document.addEventListener('nsfw-visibility-change', schedule);
    reducedMotion.addEventListener?.('change', schedule);
})();
