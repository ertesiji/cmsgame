(() => {
    const player = document.querySelector('.clover-preview-media[data-vast-url]');
    if (!player) return;
    const video = player.querySelector('video');
    const start = player.querySelector('.clover-preview-start');
    const adLayer = player.querySelector('.clover-preview-ad');
    const status = player.querySelector('[role=status]');
    let manager, loader, display, timer, settled = false;

    const dimensions = () => [Math.round(video.clientWidth), Math.round(video.clientHeight)];

    function playContent() {
        if (settled) return;
        settled = true;
        clearTimeout(timer);
        manager?.destroy();
        loader?.destroy();
        display?.destroy();
        adLayer.hidden = true;
        status.hidden = true;
        start.hidden = true;
        video.controls = true;
        video.play().catch(() => video.focus());
    }

    start.addEventListener('click', () => {
        const ima = window.google?.ima;
        if (!ima) { playContent(); return; }
        start.hidden = true;
        status.hidden = false;
        adLayer.hidden = false;
        try {
            display = new ima.AdDisplayContainer(adLayer, video);
            display.initialize();
            loader = new ima.AdsLoader(display);
            loader.addEventListener(ima.AdErrorEvent.Type.AD_ERROR, playContent);
            loader.addEventListener(ima.AdsManagerLoadedEvent.Type.ADS_MANAGER_LOADED, event => {
                if (settled) return;
                try {
                    const settings = new ima.AdsRenderingSettings();
                    settings.restoreCustomPlaybackStateOnAdBreakComplete = true;
                    manager = event.getAdsManager(video, settings);
                    manager.addEventListener(ima.AdErrorEvent.Type.AD_ERROR, playContent);
                    manager.addEventListener(ima.AdEvent.Type.CONTENT_PAUSE_REQUESTED, () => video.pause());
                    manager.addEventListener(ima.AdEvent.Type.CONTENT_RESUME_REQUESTED, playContent);
                    manager.addEventListener(ima.AdEvent.Type.ALL_ADS_COMPLETED, playContent);
                    manager.addEventListener(ima.AdEvent.Type.LOADED, event => {
                        if (!event.getAd().isLinear()) playContent();
                    });
                    manager.addEventListener(ima.AdEvent.Type.STARTED, () => {
                        clearTimeout(timer);
                        status.hidden = true;
                    });
                    manager.init(...dimensions(), ima.ViewMode.NORMAL);
                    manager.start();
                } catch { playContent(); }
            });
            const request = new ima.AdsRequest();
            request.adTagUrl = player.dataset.vastUrl;
            [request.linearAdSlotWidth, request.linearAdSlotHeight] = dimensions();
            request.nonLinearAdSlotWidth = request.linearAdSlotWidth;
            request.nonLinearAdSlotHeight = Math.round(request.linearAdSlotHeight / 3);
            request.setAdWillAutoPlay(false);
            request.setAdWillPlayMuted(video.muted);
            timer = setTimeout(playContent, 8000);
            loader.requestAds(request);
        } catch { playContent(); }
    }, {once: true});

    window.addEventListener('resize', () => {
        if (manager && !settled) manager.resize(...dimensions(), window.google.ima.ViewMode.NORMAL);
    });
})();
