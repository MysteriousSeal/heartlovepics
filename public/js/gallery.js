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
    // Here the cards are re-dealt into as many columns as the screen fits,
    // each into the currently shortest column, so every column keeps filling
    // as infinite scroll appends more.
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
    let columns = [];
    let heights = [];
    let columnCount = 0;

    function itemHeight(item) {
        // Card height in column widths (cards are image-only); a small constant
        // stands in for the gap.
        return (parseFloat(item.dataset.ratio) || 1) + 0.08;
    }

    function place(item) {
        let shortest = 0;

        heights.forEach((height, index) => {
            if (height < heights[shortest] - 0.001) {
                shortest = index;
            }
        });

        columns[shortest].appendChild(item);
        heights[shortest] += itemHeight(item);
    }

    function layout() {
        const count = columnCountFor(window.innerWidth);

        if (count === columnCount) {
            return;
        }

        columnCount = count;
        gallery.replaceChildren();
        columns = [];
        heights = [];

        for (let index = 0; index < count; index += 1) {
            const column = document.createElement('div');
            column.className = 'masonry-column';
            gallery.appendChild(column);
            columns.push(column);
            heights.push(0);
        }

        items.forEach(place);
    }

    gallery.classList.add('masonry--js');
    layout();

    let resizeFrame = 0;
    window.addEventListener('resize', () => {
        cancelAnimationFrame(resizeFrame);
        resizeFrame = requestAnimationFrame(layout);
    });

    function appendItems(html) {
        const wrapper = document.createElement('div');
        wrapper.innerHTML = html.trim();

        const newItems = Array.from(wrapper.querySelectorAll('.masonry-item'));

        newItems.forEach((item) => {
            items.push(item);
            place(item);
        });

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
        let bottom = Infinity;

        columns.forEach((column) => {
            bottom = Math.min(bottom, column.getBoundingClientRect().bottom);
        });

        return bottom === Infinity ? gallery.getBoundingClientRect().bottom : bottom;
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
