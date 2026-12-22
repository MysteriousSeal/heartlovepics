(function () {
    const gallery = document.getElementById('gallery');
    const sentinel = document.getElementById('gallery-sentinel');
    const loader = document.getElementById('gallery-loader');

    if (!gallery || !sentinel) {
        return;
    }

    // Crawlable page links stay in the HTML for bots and no-JS visitors;
    // infinite scroll replaces them for everyone else.
    const pagination = document.getElementById('gallery-pagination');
    if (pagination) {
        pagination.hidden = true;
    }

    let nextPageUrl = gallery.dataset.nextPage || '';
    let hasMore = gallery.dataset.hasMore === 'true';
    let loading = false;

    // ---- Responsive masonry ------------------------------------------------
    // The server renders 4 columns dealt round-robin (that's the no-JS layout).
    // Here every card is positioned on one grid with as many columns as the
    // screen fits, each into the currently shortest column, so the columns keep
    // filling as infinite scroll appends more. Wide posts span two columns when
    // that leaves little empty space; otherwise they stay one column wide.
    const SPAN_SLACK = 0.3; // empty space a span may leave, in column widths

    function columnCountFor(width) {
        if (width >= 1025) {
            return 4;
        }

        return width >= 641 ? 3 : 2;
    }

    function itemsInServerOrder() {
        const columns = Array.from(gallery.querySelectorAll('.masonry-column')).map((column) =>
            Array.from(column.querySelectorAll(':scope > .masonry-item')));
        const ordered = [];
        const rows = Math.max(0, ...columns.map((column) => column.length));

        for (let row = 0; row < rows; row += 1) {
            columns.forEach((column) => {
                if (column[row]) {
                    ordered.push(column[row]);
                }
            });
        }

        return ordered;
    }

    const items = itemsInServerOrder();
    let heights = [];
    let columnCount = 0;
    let columnWidth = 0;
    let gap = 0;
    let layoutWidth = 0;
    // Real heights, measured once a card is drawn (e.g. a post saved without
    // its size), keyed by the width they were measured at.
    const measured = new WeakMap();

    function cardHeight(item, width, ratio) {
        const known = measured.get(item);

        return known && Math.abs(known.width - width) < 0.5 ? known.height : width * ratio;
    }

    function setBox(item, left, top, width, spanRatio) {
        item.style.left = `${left}px`;
        item.style.top = `${top}px`;
        item.style.width = `${width}px`;
        item.classList.toggle('is-spanned', spanRatio !== null);

        if (spanRatio === null) {
            item.style.removeProperty('--span-ratio');
        } else {
            item.style.setProperty('--span-ratio', `1 / ${spanRatio}`);
        }

        // Wide posts offer their full image: say how wide it is really drawn
        // (cropped cards zoom in), so sharp screens pick the full one.
        const img = item.querySelector('img[data-natural-ratio]');

        if (img) {
            const cardRatio = spanRatio ?? (parseFloat(item.dataset.ratio) || 1);
            const shown = width * Math.max(1, cardRatio / parseFloat(img.dataset.naturalRatio));

            img.sizes = `${Math.ceil(shown)}px`;
        }
    }

    function place(item) {
        let shortest = 0;

        heights.forEach((height, index) => {
            if (height < heights[shortest] - 0.5) {
                shortest = index;
            }
        });

        const wideRatio = parseFloat(item.dataset.wideRatio);

        if (wideRatio && columnCount >= 2) {
            let pair = 0;

            for (let index = 1; index < columnCount - 1; index += 1) {
                if (Math.max(heights[index], heights[index + 1]) < Math.max(heights[pair], heights[pair + 1]) - 0.5) {
                    pair = index;
                }
            }

            const top = Math.max(heights[pair], heights[pair + 1]);
            const slack = SPAN_SLACK * columnWidth;

            if (Math.abs(heights[pair] - heights[pair + 1]) <= slack && top <= heights[shortest] + slack) {
                const width = columnWidth * 2 + gap;
                // Only as much taller than the image as the caption needs.
                item.style.width = `${width}px`;
                const caption = item.querySelector('.masonry-card-caption');
                const ratio = Math.max(wideRatio, caption ? caption.offsetHeight / width : 0);

                setBox(item, pair * (columnWidth + gap), top, width, ratio);
                heights[pair] = heights[pair + 1] = top + cardHeight(item, width, ratio) + gap;

                return;
            }
        }

        const ratio = parseFloat(item.dataset.ratio) || 1;

        setBox(item, shortest * (columnWidth + gap), heights[shortest], columnWidth, null);
        heights[shortest] += cardHeight(item, columnWidth, ratio) + gap;
    }

    function fitHeight() {
        const style = getComputedStyle(gallery);
        const padding = style.boxSizing === 'border-box' ? parseFloat(style.paddingBottom) || 0 : 0;

        gallery.style.height = `${Math.max(0, Math.max(...heights) - gap) + padding}px`;
    }

    function layout(force = false) {
        const width = gallery.clientWidth;

        if (!force && Math.abs(width - layoutWidth) < 0.5) {
            return;
        }

        layoutWidth = width;
        columnCount = columnCountFor(window.innerWidth);
        gap = parseFloat(getComputedStyle(gallery).rowGap) || 16;
        columnWidth = (width - gap * (columnCount - 1)) / columnCount;
        heights = new Array(columnCount).fill(0);
        items.forEach(place);
        fitHeight();
    }

    let relayoutFrame = 0;

    function relayout(force) {
        cancelAnimationFrame(relayoutFrame);
        relayoutFrame = requestAnimationFrame(() => layout(force));
    }

    // A card drawn taller or shorter than expected moves the cards below it.
    const cardObserver = 'ResizeObserver' in window ? new ResizeObserver((entries) => {
        let changed = false;

        entries.forEach((entry) => {
            const item = entry.target;
            const box = entry.borderBoxSize?.[0];
            const width = box ? box.inlineSize : item.offsetWidth;
            const height = box ? box.blockSize : item.offsetHeight;
            const known = measured.get(item);

            if (width > 0 && (!known || Math.abs(known.height - height) > 1 || Math.abs(known.width - width) > 0.5)) {
                measured.set(item, { width, height });
                changed = true;
            }
        });

        if (changed) {
            relayout(true);
        }
    }) : null;

    gallery.replaceChildren(...items);
    gallery.classList.add('masonry--js');
    layout(true);
    items.forEach((item) => cardObserver?.observe(item));

    window.addEventListener('resize', () => relayout(false));

    function appendItems(html) {
        const wrapper = document.createElement('div');
        wrapper.innerHTML = html.trim();

        const newItems = Array.from(wrapper.querySelectorAll('.masonry-item'));

        newItems.forEach((item) => {
            items.push(item);
            gallery.appendChild(item);
            place(item);
            cardObserver?.observe(item);
        });
        fitHeight();

        return newItems.length;
    }

    // ---- Infinite scroll ----------------------------------------------------
    // Load the next page while the shortest column still has about two
    // screens of posts left below the viewport, so new cards are already in
    // place by the time anyone scrolls to them. Checked on scroll and resize,
    // and again after each page arrives (a short page may still leave a gap).
    const PRELOAD_SCREENS = 2;
    const RETRY_DELAY_MS = 3000;
    let retryAfter = 0;

    function shortestColumnBottom() {
        return heights.length
            ? gallery.getBoundingClientRect().top + Math.min(...heights)
            : gallery.getBoundingClientRect().bottom;
    }

    function nearTheEnd() {
        const threshold = Math.max(1200, window.innerHeight * PRELOAD_SCREENS);

        return shortestColumnBottom() - window.innerHeight < threshold;
    }

    function finish() {
        loader?.classList.add('hidden');
        window.removeEventListener('scroll', onScroll);
        window.removeEventListener('resize', onScroll);
    }

    async function loadMore() {
        if (!hasMore || !nextPageUrl || loading || Date.now() < retryAfter) {
            return;
        }

        loading = true;
        loader?.classList.remove('hidden');

        try {
            const response = await fetch(nextPageUrl, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
            });

            if (!response.ok) {
                throw new Error('Failed to load images');
            }

            const data = await response.json();
            const offset = Number(data.offset) || 0;
            const appended = appendItems(data.html);

            nextPageUrl = data.next_page_url || '';
            hasMore = Boolean(data.has_more) && Boolean(nextPageUrl);
            gallery.dataset.nextPage = nextPageUrl;
            gallery.dataset.hasMore = hasMore ? 'true' : 'false';
            gallery.dataset.loadedCount = String(offset + appended);
        } catch (error) {
            console.error(error);
            // Don't hammer the server on every scroll event after a failure.
            retryAfter = Date.now() + RETRY_DELAY_MS;
            setTimeout(check, RETRY_DELAY_MS);
        } finally {
            loading = false;
        }

        if (!hasMore) {
            finish();
            return;
        }

        loader?.classList.add('hidden');
        // Layout settles on the next frame; keep loading if still short.
        requestAnimationFrame(check);
    }

    function check() {
        if (hasMore && nearTheEnd()) {
            loadMore();
        }
    }

    let scrollFrame = 0;

    function onScroll() {
        if (scrollFrame) {
            return;
        }

        scrollFrame = requestAnimationFrame(() => {
            scrollFrame = 0;
            check();
        });
    }

    if (hasMore) {
        window.addEventListener('scroll', onScroll, { passive: true });
        window.addEventListener('resize', onScroll);
        check();
    } else {
        finish();
    }
})();
