(() => {
  'use strict';
  const key = name => 'clover-green:' + name;
  const legacy = document.querySelector('.clover-language-legacy');
  if (legacy) {
    const controls = legacy.closest('.demo-menu-controls');
    if (!controls) return;
    if (controls.classList.contains('demo-menu-poki-dock')) {
      document.body.append(controls);
    } else {
      const container = document.querySelector('.home-search-container') || document.querySelector('#header > div');
      if (!container) return;
      container.classList.add('demo-language-host');
      if (container.classList.contains('home-search-container')) {
        legacy.classList.add('demo-language-poki');
        controls.classList.add('demo-menu-poki');
      }
      container.append(controls);
    }
    controls.hidden = false;
    legacy.hidden = false;
  }
  const toast = text => {
    const status = document.getElementById('demo-language-status');
    if (!status) return;
    status.textContent = text;
    status.hidden = false;
    setTimeout(() => { status.hidden = true; },3500);
  };
  const languageMenus = [...document.querySelectorAll('.clover-language')];
  if (languageMenus.length) {
    const options = languageMenus.flatMap(menu => [...menu.querySelectorAll('[data-clover-lang]')]);
    const allowed = [...new Set(options.map(button => button.dataset.cloverLang))];
    const preference = key('language');
    let service;
    let chosen = 'en';
    let requested = 0;
    document.querySelectorAll('header i, main i, footer i').forEach(icon => icon.setAttribute('translate', 'no'));
    function markLanguage(code) {
      const active = options.find(button => button.dataset.cloverLang === code);
      if (!active) return;
      const name = active.textContent.trim();
      for (const menu of languageMenus) {
        const summary = menu.querySelector('summary');
        menu.querySelector('.clover-language-label').textContent = name;
        summary.querySelector('.clover-language-flag').src = active.querySelector('.clover-language-flag').src;
        summary.setAttribute('aria-label', 'Language: ' + name);
      }
      options.forEach(button => button.setAttribute('aria-pressed', String(button.dataset.cloverLang === code)));
    }
    function rememberLanguage(code) {
      try { localStorage.setItem(preference, code); } catch {}
      const value = code === 'en' ? '' : '/en/' + code;
      const age = code === 'en' ? 0 : 31536000;
      document.cookie = 'googtrans=' + value + '; Path=/; Max-Age=' + age + '; SameSite=Lax';
    }
    function loadTranslator() {
      if (service) return service;
      service = new Promise((resolve, reject) => {
        const script = document.createElement('script');
        const fail = () => {
          clearTimeout(timeout);
          script.remove();
          delete window.cloverTranslateReady;
          reject(new Error('Translation unavailable'));
        };
        const timeout = setTimeout(fail, 12000);
        window.cloverTranslateReady = () => {
          new window.google.translate.TranslateElement({
            pageLanguage: 'en',
            includedLanguages: allowed.filter(code => code !== 'en').join(','),
            autoDisplay: false
          }, 'clover-google-translate');
          const waitForSelect = () => {
            const select = document.querySelector('#clover-google-translate .goog-te-combo');
            if (!select?.options.length) return;
            observer.disconnect();
            clearTimeout(timeout);
            delete window.cloverTranslateReady;
            resolve(select);
          };
          const observer = new MutationObserver(waitForSelect);
          observer.observe(document.getElementById('clover-google-translate'), {childList:true, subtree:true});
          waitForSelect();
        };
        script.src = 'https://translate.google.com/translate_a/element.js?cb=cloverTranslateReady';
        script.async = true;
        script.onerror = fail;
        document.head.append(script);
      }).catch(error => { service = undefined; throw error; });
      return service;
    }
    async function translatePage(code) {
      const current = ++requested;
      if (code === 'en') {
        rememberLanguage(code);
        if (chosen !== 'en' || service) location.reload();
        markLanguage(code);
        return;
      }
      try {
        const select = await loadTranslator();
        if (current !== requested) return;
        select.value = code;
        if (select.value !== code) throw new Error('Language unavailable');
        rememberLanguage(code);
        chosen = code;
        markLanguage(code);
        select.dispatchEvent(new Event('change', {bubbles:true}));
      } catch {
        if (current === requested) toast('Translation is temporarily unavailable. Try again.');
      }
    }
    options.forEach(button => button.addEventListener('click', () => {
      button.closest('.clover-language').open = false;
      translatePage(button.dataset.cloverLang);
    }));
    document.addEventListener('keydown', event => {
      if (event.key !== 'Escape') return;
      const openMenu = languageMenus.find(menu => menu.open && menu.contains(document.activeElement)) ||
        languageMenus.find(menu => menu.open);
      if (openMenu) {
        openMenu.open = false;
        openMenu.querySelector('summary').focus();
      }
    });
    let saved;
    try { saved = localStorage.getItem(preference); } catch {}
    markLanguage('en');
    if (allowed.includes(saved) && saved !== 'en') translatePage(saved);
  }
})();
