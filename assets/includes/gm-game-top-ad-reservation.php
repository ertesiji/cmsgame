<?php

function gmGameTopAdReservation(string $desktop, string $mobile = '', bool $desktopOnWideMobile = false): string
{
    $mobileAgent = preg_match('/mobile|android|iphone|ipod|ipad|tablet|playbook|touch|webos|hpwos/i',
        (string)($_SERVER['HTTP_USER_AGENT'] ?? ''));
    $class = 'gm-game-top-ad';
    if ($mobileAgent) {
        $class .= ' gm-game-top-ad--mobile';
    }
    if ($desktopOnWideMobile) {
        $class .= ' gm-game-top-ad--wide-mobile';
    }

    $style = <<<'HTML'
<style id="gm-game-top-ad-reservation">
.ads300-container:has(> #crazy-deferred-ad-300) {
    position: relative;
    background: transparent !important;
    border-color: transparent !important;
}
.ads300-container > #crazy-deferred-ad-300 {
    position: absolute;
    inset: 0;
    display: grid;
    place-content: center;
}
.gm-game-top-ad {
    container: gm-game-top-ad / inline-size;
    min-width: 0;
}
.gm-game-top-ad__space {
    display: none;
    padding: var(--gm-game-top-ad-before, 150px) 0 150px;
}
.gm-game-top-ad__space--desktop {
    padding: var(--gm-game-top-ad-desktop-before, 0px) 0
        var(--gm-game-top-ad-desktop-after, 24px);
}
.gm-game-top-ad__box {
    width: 728px;
    height: 90px;
    margin: 0 auto;
    background: rgba(128,128,128,.06);
    box-shadow: inset 0 0 0 1px rgba(128,128,128,.12);
}
.gm-game-top-ad__space--mobile .gm-game-top-ad__box {
    width: 300px;
    height: 250px;
}
.gm-game-top-ad__target {
    width: 100%;
    height: 100%;
    display: flex;
    align-items: flex-start;
    justify-content: center;
}
@container gm-game-top-ad (min-width: 728px) {
    .gm-game-top-ad:not(.gm-game-top-ad--mobile) .gm-game-top-ad__space--desktop,
    .gm-game-top-ad--wide-mobile .gm-game-top-ad__space--desktop {
        display: block;
    }
}
@container gm-game-top-ad (min-width: 300px) {
    .gm-game-top-ad--mobile .gm-game-top-ad__space--mobile {
        display: block;
    }
}
@media (hover: none) and (pointer: coarse) {
    @container gm-game-top-ad (min-width: 728px) {
        .gm-game-top-ad:not(.gm-game-top-ad--wide-mobile) .gm-game-top-ad__space--desktop {
            display: none;
        }
    }
    @container gm-game-top-ad (min-width: 300px) {
        .gm-game-top-ad .gm-game-top-ad__space--mobile {
            display: block;
        }
    }
}
</style>
HTML;

    if ($desktop === '' && $mobile === '') {
        return $style;
    }

    $markup = $style . '<div class="' . $class . '">';
    foreach (['desktop' => $desktop, 'mobile' => $mobile] as $device => $content) {
        if ($content !== '') {
            $markup .= '<div class="gm-game-top-ad__space gm-game-top-ad__space--' . $device
                . '"><div class="gm-game-top-ad__box">' . $content . '</div></div>';
        }
    }
    $alignToHeader = <<<'HTML'
<script>
(() => {
    const reservation = document.currentScript.previousElementSibling;
    const header = document.getElementById('header') || document.querySelector('header');
    if (!header) return;

    const align = () => {
        const menuBottom = Math.max(0, header.getBoundingClientRect().top) + header.offsetHeight;
        const reservationTop = reservation.getBoundingClientRect().top + window.scrollY;
        const startGap = Math.max(0, reservationTop - menuBottom);
        reservation.style.setProperty('--gm-game-top-ad-before', Math.max(0, 150 - startGap) + 'px');

        const square = document.querySelector('.ads300-container:has(#crazy-deferred-ad-300)');
        const squareRect = square?.getBoundingClientRect();
        const squareTop = squareRect?.width ? squareRect.top + window.scrollY : reservationTop;
        const targetTop = Math.max(reservationTop, squareTop);
        reservation.style.setProperty('--gm-game-top-ad-desktop-before', (targetTop - reservationTop) + 'px');
        reservation.style.setProperty('--gm-game-top-ad-desktop-after', Math.max(0, targetTop - menuBottom) + 'px');
    };
    align();
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', align, {once: true});
    }
    window.addEventListener('resize', align, {passive: true});
})();
</script>
HTML;
    return $markup . '</div>' . $alignToHeader;
}
