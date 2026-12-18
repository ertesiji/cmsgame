/* Load the banner in the available player width after trusted input. */
(function (w, d) {
    'use strict';
    var events = ['pointermove', 'pointerdown', 'touchstart', 'wheel', 'keydown', 'click'];
    var activated = false;
    w.addEventListener('pageshow', function (event) {
        if (event.persisted && activated) w.location.reload();
    });
    var mobile = w.matchMedia('(hover: none) and (pointer: coarse)').matches
        || /mobile|android|iphone|ipod|ipad|tablet/i.test(navigator.userAgent);

    function activate(event) {
        if (!event.isTrusted) return;
        var anchor = d.getElementById(mobile ? 'gm-game-banner-anchor-mobile' : 'gm-game-banner-anchor-desktop');
        if (!anchor) return;
        var width = mobile ? 300 : 728;
        if (anchor.getBoundingClientRect().width < width) return;
        var template = anchor.querySelector(mobile ? 'template[data-gm-ad-mobile]' : 'template[data-gm-ad-desktop]');
        if (!template || !template.content.firstElementChild) return;
        events.forEach(function (type) { w.removeEventListener(type, activate, true); });
        activated = true;
        anchor.id = mobile ? 'gm-mobile-ad-above-player' : 'gm-ad-above-player';
        var fragment = template.content.cloneNode(true);
        var scripts = Array.from(fragment.querySelectorAll('script'));
        var markers = scripts.map(function (script) {
            var marker = d.createComment('ad script');
            script.replaceWith(marker);
            return marker;
        });
        anchor.replaceChildren(fragment);
        scripts.forEach(function (original, index) {
            if (original.src && Array.from(d.scripts).some(function (script) { return script.src === original.src; })) {
                markers[index].remove();
                return;
            }
            var script = d.createElement('script');
            Array.from(original.attributes).forEach(function (attr) { script.setAttribute(attr.name, attr.value); });
            script.textContent = original.textContent;
            markers[index].replaceWith(script);
        });
    }
    events.forEach(function (type) { w.addEventListener(type, activate, { capture: true, passive: true }); });
})(window, document);

/* H5 catalogue-to-game transition. Google controls availability and closing. */
(function (w, d) {
    'use strict';
    if (!d.currentScript || !d.currentScript.hasAttribute('data-enable-cms-h5-play')) return;
    var publisher = d.currentScript.getAttribute('data-cms-h5-publisher');
    if (w.CMSH5Play || !/^ca-pub-\d+$/.test(publisher)) return;
    var ready = false, state = 'idle', replay = false, pending = null;
    var diagnostic = { version: '20261114h5play1', state: state, ready: ready, result: null };
    function mark(value) {
        state = value;
        diagnostic.state = value;
        d.documentElement.setAttribute('data-cms-h5-play', value);
    }
    w.CMSH5Play = {
        version: diagnostic.version,
        isPending: function () { return state === 'pending'; },
        getStatus: function () { return Object.assign({}, diagnostic); }
    };
    mark('idle');
    var sdkStarted = false;
    function ensureSDK() {
        if (sdkStarted || state === 'done') return;
        sdkStarted = true;
        diagnostic.sdkStarted = true;
        w.adsbygoogle = w.adsbygoogle || [];
        w.adBreak = w.adBreak || function (options) { w.adsbygoogle.push(options); };
        w.adConfig = w.adConfig || function (options) { w.adsbygoogle.push(options); };
        try {
            w.adConfig({ preloadAdBreaks: 'on', sound: 'off', onReady: function () {
                ready = true;
                diagnostic.ready = true;
                if (pending) pending();
            } });
            // Reuse the publisher tag and existing consent configuration if already active.
            if (!d.querySelector('script[src*="pagead/js/adsbygoogle.js"]')) {
                var sdk = d.createElement('script');
                sdk.async = true;
                sdk.crossOrigin = 'anonymous';
                sdk.src = 'https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=' + publisher;
                d.head.appendChild(sdk);
            }
        } catch (_) { /* Play's readiness deadline handles an unavailable SDK. */ }
    }
    // No H5 SDK/config/preload at page startup. Warm only after full load and
    // a real mouse interaction in the player. Touch devices initialize on Play.
    function warmFromPlayer(event) {
        if (!event.isTrusted || d.readyState !== 'complete' || state === 'done') return;
        if (!w.matchMedia('(hover: hover) and (pointer: fine)').matches) return;
        var element = event.target;
        if (element && element.closest && element.closest('#gameDiv, #gamePlay-content, #gm-play-preview-video')) ensureSDK();
    }
    d.addEventListener('pointerover', warmFromPlayer, { passive: true });
    d.addEventListener('pointermove', warmFromPlayer, { passive: true });

    d.addEventListener('click', function (event) {
        if (!event.isTrusted || replay || state === 'done') return;
        var element = event.target;
        if (!element || typeof element.closest !== 'function') return;
        var button = element.closest('.play-now-button');
        if (!button) return;
        event.preventDefault();
        event.stopImmediatePropagation();
        if (state === 'pending') return;
        mark('pending');
        var finished = false, requested = false, readinessTimer = null;
        var previousBusy = button.getAttribute('aria-busy');
        var loading = d.createElement('span');
        loading.className = 'cms-h5-loading';
        loading.setAttribute('role', 'status');
        loading.setAttribute('aria-live', 'polite');
        loading.textContent = 'Loading ad...';
        loading.style.cssText = 'display:block;font-size:14px;line-height:1.4;pointer-events:none';
        button.after(loading);
        function clearLoading() {
            if (loading.parentNode) loading.parentNode.removeChild(loading);
        }
        button.setAttribute('aria-busy', 'true');
        function pausePreview() {
            clearLoading();
            d.querySelectorAll('#gamePlay-content video, #gm-play-preview-video video, #ava-game_container video').forEach(function (video) {
                try { video.pause(); } catch (_) {}
            });
        }
        function finish(info) {
            if (finished) return;
            finished = true;
            clearLoading();
            pending = null;
            w.clearTimeout(readinessTimer);
            diagnostic.result = info && info.breakStatus || 'complete';
            mark('done');
            if (previousBusy === null) button.removeAttribute('aria-busy');
            else button.setAttribute('aria-busy', previousBusy);
            if (!button.isConnected) return;
            replay = true;
            try { button.click(); } finally { replay = false; }
        }
        function request() {
            if (finished || requested || !ready) return;
            requested = true;
            pending = null;
            w.clearTimeout(readinessTimer);
            diagnostic.result = 'requested';
            try {
                w.adBreak({
                    type: 'start',
                    name: 'catalogue_play',
                    beforeAd: pausePreview,
                    // Always called, including no-fill and frequency-limited opportunities.
                    adBreakDone: finish
                });
            } catch (_) { finish({ breakStatus: 'sdkError' }); }
        }
        if (ready) request();
        else {
            // Bound SDK initialization only. Never time out an ad that may still be showing.
            pending = request;
            readinessTimer = w.setTimeout(function () {
                finish({ breakStatus: 'sdkNotReady' });
            }, 8000);
            ensureSDK();
        }
    }, true);
})(window, document);
