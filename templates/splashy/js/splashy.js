(() => {
    const header = document.querySelector('#header');
    let docked = false;
    const updateDock = () => {
        const shouldDock = window.scrollY > 190 && !header.contains(document.activeElement);
        if (docked === shouldDock) return;
        if (shouldDock) header.style.setProperty('--splashy-header-height', header.offsetHeight + 'px');
        document.body.classList.toggle('splashy-docked', shouldDock);
        docked = shouldDock;
    };
    window.addEventListener('scroll', () => {
        if (!docked || window.scrollY <= 190) updateDock();
    }, {passive:true});
    updateDock();

    const gameGuide = document.querySelector('.splashy-game-guide');
    if (gameGuide && 'IntersectionObserver' in window) {
        const observer = new IntersectionObserver(([entry]) => {
            document.body.classList.toggle('splashy-reading-guide', entry.isIntersecting);
        }, {rootMargin:'0px 0px -62% 0px'});
        observer.observe(gameGuide);
    }

    const videoButton = document.querySelector('#splashy-video-button');
    if (videoButton) {
        const panel = document.getElementById(videoButton.getAttribute('aria-controls'));
        const title = panel.querySelector('h2');
        const frame = panel.querySelector('iframe[data-splashy-walkthrough]');
        const close = () => {
            panel.hidden = true;
            videoButton.setAttribute('aria-expanded', 'false');
            frame.removeAttribute('src');
            videoButton.focus();
        };
        videoButton.addEventListener('click', () => {
            if (!panel.hidden) {
                close();
                return;
            }
            panel.hidden = false;
            videoButton.setAttribute('aria-expanded', 'true');
            frame.src = frame.dataset.splashyWalkthrough;
            title.focus({preventScroll:true});
            panel.scrollIntoView({
                behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth',
                block: 'start',
            });
        });
        document.querySelector('#splashy-video-close').addEventListener('click', close);
    }

    const catalogSearch = document.querySelector('#splashy-search-form');
    if (catalogSearch) {
        const input = catalogSearch.elements.q;
        const clear = document.querySelector('#splashy-search-clear');
        const status = document.querySelector('#splashy-search-status');
        let timer, pending;
        input.addEventListener('input', () => {
            clearTimeout(timer);
            pending?.abort();
            const query = input.value.trim();
            clear.hidden = !query;
            timer = setTimeout(async () => {
                const request = new AbortController();
                pending = request;
                const target = new URL(catalogSearch.action);
                if (query) target.searchParams.set('q', query);
                const fragment = new URL(target);
                fragment.searchParams.set('search_fragment','1');
                try {
                    const response = await fetch(fragment,{signal:request.signal});
                    if (!response.ok) throw Error('Search failed');
                    const next = new DOMParser().parseFromString(await response.text(),'text/html').querySelector('#splashy-search-results');
                    if (!next || request.signal.aborted) return;
                    document.querySelector('#splashy-search-results').replaceWith(next);
                    history.replaceState(null,'',target);
                    status.textContent = next.querySelector('h2').textContent.trim();
                } catch {
                    if (!request.signal.aborted) status.textContent = 'Press Search to reload the results.';
                }
            },250);
        });
    }

    const more = document.querySelector('#splashy-more-new');
    if (!more) return;
    const status = document.querySelector('#splashy-more-status');
    const grid = document.querySelector('#splashy-new-grid');
    let loading = false;
    let page = 2;
    more.addEventListener('click', async event => {
        if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        if (loading) return;
        loading = true;
        more.setAttribute('aria-busy','true');
        status.textContent = 'Loading games...';
        const url = new URL(more.href);
        url.searchParams.set('splashy_batch','1');
        url.searchParams.set('page',String(page));
        try {
            const response = await fetch(url);
            if (!response.ok || !response.headers.has('X-Splashy-Has-More')) throw Error('Invalid game list');
            const batch = new DOMParser().parseFromString(await response.text(),'text/html');
            const blocks = [...batch.body.children];
            const count = batch.querySelectorAll('.cg-tile').length;
            grid.append(...blocks);
            document.dispatchEvent(new Event('splashy:games-added'));
            status.textContent = count ? count + ' more games loaded.' : 'All new games are shown.';
            if (response.headers.get('X-Splashy-Has-More') === '1') {
                url.searchParams.delete('splashy_batch');
                url.searchParams.set('page',String(++page));
                more.href = url.href;
            } else {
                more.hidden = true;
            }
        } catch {
            status.textContent = 'Could not load more games. Try again.';
        } finally {
            more.removeAttribute('aria-busy');
            loading = false;
        }
    });
})();

