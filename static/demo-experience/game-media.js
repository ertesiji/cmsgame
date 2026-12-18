(() => {
    const signals = new AbortController();
    const options = { passive: true, signal: signals.signal };

    function begin(event) {
        if (!event.isTrusted) return;
        signals.abort();
        document.querySelectorAll('iframe[data-gm-walkthrough]').forEach(frame => {
            frame.src = frame.dataset.gmWalkthrough;
            delete frame.dataset.gmWalkthrough;
        });
        if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;

        const previews = new WeakMap();
        const observer = new IntersectionObserver(entries => {
            for (const {target, isIntersecting} of entries) {
                let video = previews.get(target);
                if (!isIntersecting) {
                    video?.pause();
                    continue;
                }
                if (!video) {
                    let url;
                    try { url = new URL(target.dataset.gmPreview, location.href); }
                    catch { observer.unobserve(target); continue; }
                    if (!/\.mp4$/i.test(url.pathname) || (url.protocol !== 'https:' && url.origin !== location.origin)) {
                        observer.unobserve(target);
                        continue;
                    }
                    video = document.createElement('video');
                    video.className = 'gm-stage-video';
                    video.muted = true;
                    video.defaultMuted = true;
                    video.loop = true;
                    video.playsInline = true;
                    video.preload = 'none';
                    video.setAttribute('aria-hidden', 'true');
                    video.addEventListener('playing', () => video.classList.add('is-playing'), { once: true });
                    video.addEventListener('error', () => {
                        observer.unobserve(target);
                        video.remove();
                    }, { once: true });
                    video.src = url.href;
                    target.append(video);
                    previews.set(target, video);
                }
                video.play().catch(() => {});
            }
        });
        document.querySelectorAll('[data-gm-preview]:not([data-gm-preview=""])').forEach(stage => observer.observe(stage));
    }

    for (const event of ['pointermove', 'pointerdown', 'wheel', 'touchstart', 'keydown']) {
        window.addEventListener(event, begin, options);
    }
})();
