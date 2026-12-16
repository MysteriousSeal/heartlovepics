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

    async function loadMore() {
        if (!hasMore || !nextPageUrl || loading) {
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
            hasMore = data.has_more;
            gallery.dataset.nextPage = nextPageUrl;
            gallery.dataset.hasMore = hasMore ? 'true' : 'false';
            gallery.dataset.loadedCount = String(offset + appended);

            if (!hasMore) {
                loader?.classList.add('hidden');
                observer.disconnect();
            }
        } catch (error) {
            console.error(error);
            loader?.classList.add('hidden');
        } finally {
            loading = false;
        }
    }

    const observer = new IntersectionObserver((entries) => {
        if (entries.some((entry) => entry.isIntersecting)) {
            loadMore();
        }
    }, {
        rootMargin: '400px 0px',
    });

    if (hasMore) {
        observer.observe(sentinel);
    } else {
        loader?.classList.add('hidden');
    }
})();