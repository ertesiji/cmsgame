(() => {
    const header = document.getElementById('header');
    if (!header) return;
    const toggles = [...header.querySelectorAll('.menu-ul [data-kizi-popup]')];

    function setPopup(toggle, open) {
        const panel = document.getElementById(toggle.getAttribute('aria-controls'));
        toggle.setAttribute('aria-expanded', String(open));
        toggle.classList.toggle('active', open);
        panel.classList.toggle('fn-hide', !open);
    }

    toggles.forEach(toggle => toggle.addEventListener('click', event => {
        event.preventDefault();
        const open = toggle.getAttribute('aria-expanded') !== 'true';
        toggles.forEach(other => setPopup(other, other === toggle && open));
        if (open) document.getElementById(toggle.getAttribute('aria-controls')).querySelector('input[type=text]')?.focus();
    }));
    document.addEventListener('click', event => {
        toggles.filter(toggle => !toggle.parentElement.contains(event.target)).forEach(toggle => setPopup(toggle, false));
    });
    document.addEventListener('keydown', event => {
        if (event.key !== 'Escape') return;
        const open = toggles.find(toggle => toggle.getAttribute('aria-expanded') === 'true');
        if (!open) return;
        setPopup(open, false);
        open.focus();
    });
})();
