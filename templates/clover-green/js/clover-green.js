/* Clover Green behaviors. All requests stay within the original demo CMS. */
(() => {
  'use strict';
  const body = document.body, base = body.dataset.base || '', route = body.dataset.route;
  const key = name => `clover-green:${name}`;
  const read = name => { try { const value = JSON.parse(localStorage.getItem(key(name)) || '[]'); return Array.isArray(value) ? value.filter(Number.isInteger).slice(0, 100) : []; } catch { return []; } };
  const write = (name, value) => { try { localStorage.setItem(key(name), JSON.stringify(value.slice(0, 100))); } catch { toast('Your browser could not save this list.'); } };
  const toast = message => { const el = document.getElementById('clover-toast'); el.textContent = message; el.hidden = false; el.classList.add('clover-toast-visible'); clearTimeout(el._timer); el._timer = setTimeout(() => { el.hidden = true; el.classList.remove('clover-toast-visible'); }, 3200); };
  document.documentElement.classList.add('cg-mouse');
  document.addEventListener('touchstart', () => document.documentElement.classList.remove('cg-mouse'), { once: true, passive: true });
  const refreshHearts = () => document.querySelectorAll('[data-favorite]').forEach(button => {
    const active = read('favorites').includes(Number(button.dataset.favorite));
    button.classList.toggle('is-active', active); button.setAttribute('aria-pressed', String(active));
    const icon = button.querySelector('i'); if (icon) icon.className = active ? 'fa-solid fa-heart' : 'fa-regular fa-heart';
  });
  refreshHearts();
  async function collection() {
    const grid = document.querySelector('[data-collection]'); if (!grid) return;
    const ids = read(grid.dataset.collection); if (!ids.length) { grid.replaceChildren(); document.getElementById('clover-empty')?.removeAttribute('hidden'); return; }
    try {
      const response = await fetch(`${base}/?clover_collection=1&ids=${ids.join(',')}`, { credentials: 'same-origin' });
      if (!response.ok) throw new Error();
      const games = await response.json();
      grid.innerHTML = games.map(game => game.html).join('');
      document.getElementById('clover-empty')?.setAttribute('hidden', ''); refreshHearts();
    } catch { toast('The game list could not be loaded. Please try again.'); }
  }
  collection();
  let activePreview;
  let previewTimer;
  let previewVideo;
  function stopPreview() {
    clearTimeout(previewTimer);
    if (previewVideo) {
      previewVideo.remove();
      previewVideo.pause();
      previewVideo.removeAttribute('src');
      previewVideo.load();
      previewVideo = undefined;
    }
    activePreview = undefined;
  }
  document.addEventListener('pointerover', event => {
    if (event.pointerType === 'touch' || matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    const card = event.target.closest('a[data-clover-preview]');
    if (!card || card === activePreview) return;
    stopPreview();
    activePreview = card;
    previewTimer = setTimeout(() => {
      const video = document.createElement('video');
      video.className = 'clover-hover-video';
      video.muted = true;
      video.defaultMuted = true;
      video.loop = true;
      video.playsInline = true;
      video.setAttribute('aria-hidden','true');
      video.addEventListener('playing', () => video.classList.add('is-playing'), {once:true});
      video.addEventListener('error', stopPreview, {once:true});
      previewVideo = video;
      video.src = card.dataset.cloverPreview;
      card.append(video);
      video.play().catch(() => { if (previewVideo === video) stopPreview(); });
    }, 220);
  });
  document.addEventListener('pointerout', event => {
    if (activePreview?.contains(event.target) && !activePreview.contains(event.relatedTarget)) stopPreview();
  });
  window.addEventListener('blur',stopPreview);
  const player = document.getElementById('clover-player');
  async function action(type, values = {}) {
    const response = await fetch(`${base}/?clover_action=${type}`, {
      method: 'POST', credentials: 'same-origin', headers: { 'X-Clover-Nonce': body.dataset.nonce },
      body: new URLSearchParams({ game_id: player?.dataset.gameId || '', ...values })
    });
    const result = await response.json(); if (!response.ok || !result.ok) throw new Error('Request failed'); return result;
  }
  function play() {
    if (!player) return;
    player.scrollIntoView({ behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'center' });
    if (player.querySelector('iframe')) return;
    let url; try { url = new URL(player.dataset.playUrl, location.href); } catch { toast('This game does not have a valid play link.'); return; }
    if (!['https:', 'http:'].includes(url.protocol)) return;
    const frame = document.createElement('iframe'); frame.src = url.href;
    frame.title = document.querySelector('.clover-launch h1')?.textContent || 'Game';
    frame.allow = 'autoplay; fullscreen; gamepad'; frame.allowFullscreen = true;
    frame.referrerPolicy = 'strict-origin-when-cross-origin'; player.replaceChildren(frame);
    const id = Number(player.dataset.gameId); write('recent', [id, ...read('recent').filter(x => x !== id)]);
    action('play').catch(() => {});
  }
  document.addEventListener('click', async event => {
    const heart = event.target.closest('[data-favorite]');
    if (heart) {
      event.preventDefault(); const id = Number(heart.dataset.favorite), list = read('favorites'), exists = list.includes(id);
      write('favorites', exists ? list.filter(x => x !== id) : [id, ...list]); refreshHearts();
      toast(exists ? 'Removed from favorites' : 'Saved to favorites'); if (route === 'favorite-games') collection();
    }
    if (event.target.closest('[data-play]')) play();
    if (event.target.closest('[data-fullscreen]') && player) {
      try { if (document.fullscreenElement) await document.exitFullscreen(); else await player.requestFullscreen(); } catch { toast('Fullscreen is not available in this browser.'); }
    }
    const vote = event.target.closest('[data-vote]');
    if (vote && player) {
      try { await action(vote.dataset.vote); const count = vote.querySelector('span'); count.textContent = String(Number(count.textContent) + 1); vote.disabled = true; toast('Thanks for your feedback'); }
      catch { toast('Your feedback could not be saved. Please try again later.'); }
    }
    if (event.target.closest('[data-report]')) document.getElementById('clover-report')?.showModal();
    if (event.target.closest('#clover-report-send')) {
      const button = event.target.closest('button'); button.disabled = true;
      try { await action('report', { reason: document.getElementById('clover-report-reason').value }); document.getElementById('clover-report').close(); toast('Report sent. Thank you.'); }
      catch { toast('The report could not be sent. Please try again later.'); }
      finally { button.disabled = false; }
    }
  });
  const search = document.querySelector('form[data-cg-search]');
  const searchButton = document.getElementById('cg-search-button');
  if (search) {
    const input = search.querySelector('input[type=search]');
    const results = search.querySelector('.clover-search-results');
    let timer, pending;
    const hideResults = () => {
      clearTimeout(timer);
      pending?.abort();
      results.hidden = true;
    };
    const searchPage = value => base + '/search/' + encodeURIComponent(value);
    const message = text => {
      const line = document.createElement('p');
      line.textContent = text;
      results.replaceChildren(line);
      results.hidden = false;
    };
    async function suggest(value) {
      const request = new AbortController();
      pending = request;
      try {
        const params = new URLSearchParams({clover_suggest:'1', q:value});
        const response = await fetch(base + '/?' + params, {signal:request.signal});
        if (!response.ok) throw new Error();
        const games = await response.json();
        if (request.signal.aborted) return;
        if (!games.length) { message('No games found.'); return; }
        const links = games.map(game => {
          const link = document.createElement('a');
          link.href = game.url;
          const thumbnail = document.createElement('img');
          thumbnail.src = game.image;
          thumbnail.alt = '';
          const title = document.createElement('span');
          title.textContent = game.name;
          link.append(thumbnail,title);
          return link;
        });
        const all = document.createElement('a');
        all.href = searchPage(value);
        all.className = 'clover-search-all';
        all.textContent = 'See all results';
        results.replaceChildren(...links,all);
        results.hidden = false;
      } catch {
        if (!request.signal.aborted) message('Press Enter to search all games.');
      }
    }
    const queueSearch = () => {
      hideResults();
      const value = input.value.trim();
      if (value.length >= 2 && value.length <= 64) timer = setTimeout(() => suggest(value),200);
    };
    input.maxLength = 64;
    input.addEventListener('input',queueSearch);
    input.addEventListener('focus',queueSearch);
    search.addEventListener('submit',event => {
      event.preventDefault();
      const value = input.value.trim();
      if (value) location.assign(searchPage(value));
    });
    function closeSearch() {
      hideResults();
      search.classList.remove('clover-search-open');
      searchButton?.setAttribute('aria-expanded','false');
    }
    searchButton?.setAttribute('aria-expanded','false');
    searchButton?.addEventListener('click', () => {
      if (search.classList.contains('clover-search-open')) closeSearch();
      else {
        search.classList.add('clover-search-open');
        searchButton.setAttribute('aria-expanded','true');
        input.focus();
      }
    });
    document.addEventListener('click',event => {
      if (!search.contains(event.target) && !searchButton?.contains(event.target)) closeSearch();
    });
    document.addEventListener('keydown',event => {
      if (event.key === 'Escape') closeSearch();
      if (event.key === 'ArrowDown' && event.target === input && !results.hidden) {
        event.preventDefault();
        results.querySelector('a')?.focus();
      }
    });
  }
  const menuButton = document.getElementById('cg-menu-button'), menu = document.getElementById('clover-mobile-menu');
  menuButton?.addEventListener('click', () => { menu.hidden = !menu.hidden; menuButton.setAttribute('aria-expanded', String(!menu.hidden)); });
  document.querySelectorAll('.cg-nav__link').forEach(link => {
    link.classList.remove('is-active'); const path = new URL(link.href).pathname.replace(base, '').replace(/^\//, '');
    if (path === (route === 'home' ? '' : route) || (route === 'category' && path === 'categories')) link.classList.add('is-active');
  });
  document.querySelectorAll('.signin-form,.signup-form').forEach(form => {
    const original = new URL(body.dataset.origin);
    if (location.origin !== original.origin) {
      location.replace(original.href.replace(/\/$/, '') + '/' + route);
      return;
    }
    form.querySelector('[data-clover-auth-fields]').disabled = false;
    form.addEventListener('submit', async event => {
      event.preventDefault(); const button = form.querySelector('[type=submit]'); if (button) button.disabled = true;
      try {
        const response = await fetch(`${base}/gm-request.php?t=${form.classList.contains('signin-form') ? 'login' : 'register'}`, { method: 'POST', body: new FormData(form), credentials: 'same-origin' });
        const result = await response.json();
        if (Number(result.status) === 200) {
          const next = new URL(result.redirect_url || base + '/', location.href);
          location.assign(next.origin === location.origin ? next.href : base + '/');
        }
        else toast(result.error_message || 'Please check the form and try again.');
      } catch { toast('The request could not be completed. Please try again.'); }
      finally { if (button) button.disabled = false; }
    });
  });
  document.addEventListener('keydown', event => { if (event.key === 'Escape' && menu && !menu.hidden) { menu.hidden = true; menuButton?.setAttribute('aria-expanded', 'false'); } });
})();
