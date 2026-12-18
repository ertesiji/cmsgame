(() => {
  'use strict';
  const assets = document.currentScript;
  const base = assets.dataset.site;
  const key = 'clover-green:favorites';
  const catalog = new Map();
  const buttons = new Map();
  const directory = document.querySelector('[data-demo-favorites]');
  const cards = 'a[href*="/game/"]';
  let sequence = 0;
  const read = () => {
    try {
      const list = JSON.parse(localStorage.getItem(key) || '[]');
      return Array.isArray(list) ? list.filter(Number.isInteger).slice(0,100) : [];
    } catch { return []; }
  };
  const slugFrom = link => {
    try {
      const url = new URL(link.href);
      const root = new URL(base);
      const prefix = root.pathname.replace(/\/$/, '') + '/game/';
      if (url.origin !== root.origin || !url.pathname.startsWith(prefix)) return '';
      return decodeURIComponent(url.pathname.slice(prefix.length).replace(/\/$/,''));
    } catch { return ''; }
  };
  function refresh() {
    const saved = new Set(read());
    for (const [slug, group] of buttons) {
      for (const button of group) {
        if (!button.isConnected) group.delete(button);
        else button.setAttribute('aria-pressed', String(saved.has(catalog.get(slug)?.id)));
      }
      if (!group.size) buttons.delete(slug);
    }
  }
  async function request(values) {
    const url = new URL(base + '/index.php');
    url.search = new URLSearchParams({demo_favorites: '1', ...values});
    const response = await fetch(url, {credentials:'same-origin'});
    if (!response.ok) throw new Error('Favorites request failed');
    const entries = await response.json();
    for (const game of entries) catalog.set(game.slug,game);
    return entries;
  }
  function decorate(root) {
    const links = [...root.querySelectorAll(cards)];
    if (root.matches?.(cards)) links.unshift(root);
    for (const link of links) {
      const picture = link.querySelector('img, .gameicon');
      if (!picture || link.dataset.favoriteDecorated) continue;
      if (!link.matches('.game-item,.new-games-list,.home-top-games-list,[data-wt-video],.g-media') && !link.closest('.post,.play-game-post,.splide__slide')) continue;
      const slug = slugFrom(link);
      if (!slug) continue;
      const name = link.getAttribute('aria-label') || picture.getAttribute('alt') || slug.replaceAll('-',' ');
      const button = document.createElement('button');
      button.type = 'button';
      button.className = 'demo-game-heart';
      button.setAttribute('aria-label','Favorite '+name);
      button.setAttribute('aria-pressed','false');
      button.dataset.favoriteSlug = slug;
      button.innerHTML = '<svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0l-1 1-1-1a5.5 5.5 0 1 0-7.8 7.8l1 1L12 21l7.8-7.6 1-1a5.5 5.5 0 0 0 0-7.8Z"/></svg>';
      link.dataset.favoriteDecorated = '1';
      if (CSS.supports('anchor-name: --demo-game-card') && CSS.supports('top: anchor(top)')) {
        const anchor = '--demo-game-card-' + (++sequence);
        link.style.setProperty('anchor-name',anchor);
        button.style.setProperty('position-anchor',anchor);
        button.classList.add('demo-game-heart--anchor');
        link.after(button);
      } else {
        const parent = link.parentElement;
        if (parent.matches('.post,.play-game-post,.splide__slide,li')) {
          parent.classList.add('demo-game-heart-host');
          link.after(button);
        } else {
          const wrapper = document.createElement('div');
          wrapper.className = link.className + ' demo-game-heart-host';
          link.before(wrapper);
          wrapper.append(link,button);
          link.classList.add('demo-game-heart-child');
        }
      }
      if (!buttons.has(slug)) buttons.set(slug,new Set());
      buttons.get(slug).add(button);
    }
  }
  function render(entries) {
    if (!directory) return;
    const grid = directory.querySelector('.demo-favorites-list');
    const message = directory.querySelector('[role=status]');
    const byId = new Map(entries.map(game => [game.id,game]));
    grid.replaceChildren();
    for (const id of read()) {
      const game = byId.get(id);
      if (!game) continue;
      const card = document.createElement('article');
      const link = document.createElement('a');
      const image = document.createElement('img');
      const name = document.createElement('span');
      link.className = 'game-item';
      link.href = game.url;
      image.src = game.image;
      image.alt = '';
      image.loading = 'lazy';
      name.textContent = game.title;
      link.append(image,name);
      card.append(link);
      grid.append(card);
    }
    message.hidden = Boolean(grid.childElementCount);
    message.textContent = 'Use the heart on a game card to save it here.';
    decorate(grid);
  }
  async function sync() {
    const ids = read();
    try { render(ids.length ? await request({ids:ids.join(',')}) : []); }
    catch {
      const status = directory?.querySelector('[role=status]');
      if (status) {status.textContent = 'Favorites could not be loaded. Try reloading the page.';status.hidden = false;}
    }
    refresh();
  }
  decorate(document);
  const observer = new MutationObserver(records => {
    for (const record of records) for (const element of record.addedNodes) {
      if (element instanceof Element && !element.matches('.demo-game-heart')) decorate(element);
    }
    refresh();
  });
  observer.observe(document.body,{childList:true,subtree:true});
  document.addEventListener('click',async event => {
    const button = event.target.closest('button[data-favorite-slug]');
    if (!button) return;
    event.preventDefault();
    event.stopPropagation();
    button.disabled = true;
    try {
      const slug = button.dataset.favoriteSlug;
      const game = catalog.get(slug) || (await request({slug}))[0];
      if (!game) throw new Error('Game not available');
      const list = read();
      const update = list.includes(game.id) ? list.filter(id => id !== game.id) : [game.id,...list];
      localStorage.setItem(key,JSON.stringify(update.slice(0,100)));
      if (directory) await sync();
      else refresh();
    } catch {
      const message = document.getElementById('demo-favorite-status');
      if (message) {message.textContent = 'Could not update favorites. Try again.';message.hidden = false;setTimeout(() => {message.hidden=true;},3000);}
    } finally {button.disabled = false;}
  },true);
  addEventListener('storage',event => {if (event.key === key || event.key === null) sync();});
  sync();
})();