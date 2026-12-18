(() => {
    'use strict';
    const config = window.gpsProRecentConfig;
    if (!config || window.gpsProRecentReady) return;
    window.gpsProRecentReady = true;
    const fixedNewMode = config.theme === 'poki-pro' && config.mode === 'new';
    const guestAdaptiveMode = config.theme === 'poki-pro' && config.mode === 'guest';
    const storageKey = 'gpsProRecentGamesV1';
    function valid(item) {
        if (!item || !Number.isSafeInteger(Number(item.id)) || Number(item.id) <= 0) return false;
        try {
            const url = new URL(item.url, location.origin), image = new URL(item.image, location.origin);
            return url.origin === location.origin && /^https?:$/.test(image.protocol) && /\/game\//.test(url.pathname);
        } catch (_) { return false; }
    }
    function localGames() {
        try { const rows = JSON.parse(localStorage.getItem(storageKey) || '[]'); return Array.isArray(rows) ? rows.filter(valid).slice(0, 30) : []; }
        catch (_) { return []; }
    }
    function unique(rows) {
        const ids = new Set();
        return rows.filter(item => valid(item) && !ids.has(Number(item.id)) && ids.add(Number(item.id))).slice(0, 30);
    }
    function playedLocalGames() {
        return localGames().filter(item => item.kind !== 'new' && item.kind !== 'recommended');
    }
    function save(rows, replaceCookieHistory = false) {
        try { localStorage.setItem(storageKey, JSON.stringify(rows)); } catch (_) {}
        // Keep the ID-only fallback when browser storage is unavailable, and
        // keep the existing View all page compatible without changing Free code.
        const previous = document.cookie.split('; ').find(value => value.startsWith('gps_pro_recent_ids='));
        let oldIds = [];
        try { oldIds = decodeURIComponent(previous?.split('=')[1] || '').match(/[0-9]+/g) || []; } catch (_) {}
        const ids = [...new Set([...rows.map(item => Number(item.id)), ...(replaceCookieHistory ? [] : oldIds.map(Number))])].filter(id => Number.isSafeInteger(id) && id > 0).slice(0, 30);
        const options = '; Max-Age=25920000; Path=/; SameSite=Lax' + (location.protocol === 'https:' ? '; Secure' : '');
        document.cookie = 'gps_pro_recent_ids=' + encodeURIComponent(ids.join(',')) + options;
        document.cookie = 'playedgames=' + encodeURIComponent(',' + ids.join(',,') + ',') + options;
    }
    function record() {
        if (!valid(config.current)) return;
        const serverHistory = config.mode === 'recent' ? (config.games || []).filter(item => item.kind !== 'new' && item.kind !== 'recommended') : [];
        save(unique([config.current, ...playedLocalGames(), ...serverHistory]), guestAdaptiveMode);
    }
    function preview(card, source) {
        if (!source) return;
        let url;
        try { url = new URL(source, location.origin); if (!/^https?:$/.test(url.protocol)) return; } catch (_) { return; }
        let video = null;
        const stop = () => {
            if (!video) return;
            const previous = video;
            video = null;
            previous.pause();
            previous.removeAttribute('src');
            previous.load();
            previous.remove();
        };
        const start = () => {
            if (video || matchMedia('(prefers-reduced-motion: reduce)').matches) return;
            const next = document.createElement('video');
            video = next;
            next.muted = true;
            next.loop = true;
            next.playsInline = true;
            next.preload = 'none';
            next.setAttribute('aria-hidden', 'true');
            next.addEventListener('playing', () => { if (video === next) next.classList.add('is-playing'); });
            next.addEventListener('error', stop, {once:true});
            next.src = url.href;
            card.append(next);
            next.play().catch(() => { if (video === next) stop(); });
        };
        card.addEventListener('pointerenter', event => { if (event.pointerType !== 'touch') start(); });
        card.addEventListener('pointerleave', stop);
        card.addEventListener('focus', start);
        card.addEventListener('blur', stop);
        card.stopRecentPreview = stop;
    }
    function mount() {
        if (!config.mount && !config.home) return true;
        const selectors = {'crazygames-pro':'.gps-cp-layout>main', 'y8-pro':'.gps-md-home', 'kizi-pro':'.gps-sp-kizi-main', 'poki-pro':'.gps-sp-poki-head'};
        const host = document.querySelector(selectors[config.theme]);
        if (!host) return false;
        if (host.querySelector('.gps-of-recent')) return true;
        host.querySelectorAll('.gps-cp-recent,.gps-cp-continue,.gps-md-continue').forEach(node => node.remove());
        const section = document.createElement('section');
        section.className = 'gps-of-recent';
        section.dataset.theme = config.theme;
        const initialNewMode = fixedNewMode || (guestAdaptiveMode && playedLocalGames().length === 0);
        const sectionName = initialNewMode ? 'New Games' : 'Recently Played';
        section.dataset.mode = initialNewMode ? 'new' : 'recent';
        section.setAttribute('aria-label', sectionName);
        section.innerHTML = '<header><h2>' + sectionName + '</h2><a>View all</a></header><div class="gps-of-recent-scroller"><button type="button" data-step="-1" aria-label="Previous games">&#8249;</button><div class="gps-of-recent-track" tabindex="0" aria-label="' + sectionName + '"></div><button type="button" data-step="1" aria-label="More games">&#8250;</button></div><p class="gps-of-recent-empty">Play a game and it will appear here. Your recent games stay in this browser.</p>';
        section.querySelector('header a').href = initialNewMode ? (config.allNew || config.all) : (config.allRecent || config.all);
        section.querySelectorAll('[data-step]').forEach(button => {
            button.innerHTML = '<i class="fa fa-chevron-' + (button.dataset.step === '-1' ? 'left' : 'right') + '" aria-hidden="true"></i>';
        });
        section.querySelector('header a').addEventListener('click', () => save(unique(playedLocalGames()), guestAdaptiveMode));
        const track = section.querySelector('.gps-of-recent-track');
        function render() {
            // Server metadata is current; local ordering survives logout and theme changes.
            const serverGames = config.games || [], server = new Map(serverGames.map(game => [Number(game.id), game]));
            const localRows = playedLocalGames();
            const newMode = fixedNewMode || (guestAdaptiveMode && localRows.length === 0);
            const activeName = newMode ? 'New Games' : 'Recently Played';
            section.dataset.mode = newMode ? 'new' : 'recent';
            section.setAttribute('aria-label', activeName);
            section.querySelector('header h2').textContent = activeName;
            section.querySelector('header a').href = newMode ? (config.allNew || config.all) : (config.allRecent || config.all);
            track.setAttribute('aria-label', activeName);
            const playedRows = newMode ? [] : unique([...localRows.map(game => ({...(server.get(Number(game.id)) || {}), ...game, kind:'recent'})), ...serverGames.filter(game => game.kind !== 'recommended' && game.kind !== 'new')]);
            const playedIds = new Set(playedRows.map(game => Number(game.id)));
            const rows = newMode ? serverGames : [...playedRows, ...serverGames.filter(game => game.kind === 'recommended' && !playedIds.has(Number(game.id)))];
            track.querySelectorAll('a').forEach(card => card.stopRecentPreview?.());
            track.replaceChildren();
            const visibleRows = config.theme === 'poki-pro' ? rows.slice(0, 12) : rows;
            const maxPlays = Math.max(1, ...visibleRows.map(game => Number(game.plays) || 1));
            visibleRows.forEach((game, index) => {
                const card = document.createElement('a'), image = document.createElement('img'), title = document.createElement('strong');
                card.href = game.url;
                card.dataset.gameId = game.id;
                image.src = game.image;
                image.alt = '';
                image.width = config.theme === 'poki-pro' ? 114 : 170;
                image.height = config.theme === 'poki-pro' ? 114 : 127;
                image.loading = index < 6 ? 'eager' : 'lazy';
                image.decoding = 'async';
                title.textContent = game.title;
                card.title = game.title;
                card.append(image, title);
                if (config.theme === 'poki-pro') {
                    const recommended = game.kind === 'recommended' || game.kind === 'new', plays = Math.max(1, Number(game.plays) || 1), label = game.kind === 'new' ? 'New' : (recommended ? 'Recommended' : (plays === 1 ? '1 play' : plays + ' plays'));
                    const meta = document.createElement('span'), meter = document.createElement('span'), fill = document.createElement('i'), count = document.createElement('small');
                    meta.className = 'gps-of-recent-meta';
                    meter.className = recommended ? 'gps-of-recent-reason' : 'gps-of-recent-meter';
                    if (recommended) {
                        meta.classList.add('is-recommended');
                        fill.className = game.kind === 'new' ? 'fa fa-plus' : 'fa fa-thumbs-up';
                        fill.setAttribute('aria-hidden', 'true');
                    } else { fill.style.setProperty('--recent-progress', Math.max(16, Math.round(plays / maxPlays * 100)) + '%'); }
                    count.textContent = label;
                    meter.append(fill);
                    meta.append(meter, count);
                    card.append(meta);
                    card.setAttribute('aria-label', game.title + ', ' + label);
                }
                preview(card, game.video);
                track.append(card);
            });
            section.querySelector('.gps-of-recent-scroller').hidden = rows.length === 0;
            section.querySelector('.gps-of-recent-empty').hidden = rows.length !== 0;
            section.querySelector('header a').hidden = newMode ? rows.length === 0 : playedRows.length === 0;
            updateButtons();
        }
        function updateButtons() {
            section.querySelector('[data-step="-1"]').disabled = track.scrollLeft <= 12;
            section.querySelector('[data-step="1"]').disabled = track.scrollLeft >= track.scrollWidth - track.clientWidth - 12;
            section.querySelectorAll('[data-step]').forEach(button => { button.hidden = button.disabled; });
        }
        section.querySelectorAll('[data-step]').forEach(button => button.addEventListener('click', () => track.scrollBy({left:Number(button.dataset.step) * Math.max(180, track.clientWidth * .75), behavior:matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth'})));
        track.addEventListener('scroll', updateButtons, {passive:true});
        if (config.theme === 'poki-pro') host.append(section); else host.prepend(section);
        if (guestAdaptiveMode && localGames().some(item => item.kind === 'new' || item.kind === 'recommended')) save(unique(playedLocalGames()), true);
        render();
        new ResizeObserver(updateButtons).observe(track);
        window.addEventListener('storage', event => { if (event.key === storageKey) render(); });
        window.addEventListener('pageshow', render);
        return true;
    }
    function start() {
        // Match the CMS's existing history semantics: opening a playable game records it.
        record();
        if (config.current) document.addEventListener('click', event => {
            if (event.target.closest?.('.play-now-button,.gamePlay-button,.gamePlay-icon,#gamePlay-content')) record();
        }, {capture:true});
        if (!mount()) {
            const observer = new MutationObserver(() => { if (mount()) observer.disconnect(); });
            observer.observe(document.body, {childList:true,subtree:true});
            setTimeout(() => observer.disconnect(), 10000);
        }
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start, {once:true}); else start();
})();
