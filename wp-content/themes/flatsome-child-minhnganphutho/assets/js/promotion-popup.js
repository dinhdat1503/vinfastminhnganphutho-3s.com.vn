jQuery(function ($) {
    const popup = document.querySelector('.vf-promotion-popup');
    if (!popup) {
        return;
    }

    const card = popup.querySelector('.pum-container');
    const closeButton = card.querySelector('.pum-close');
    const popupId = Number(popup.id.slice('pum-'.length));
    const displayTime = 15000;
    let timer;
    let previousFocus;
    let restoreFocus;

    closeButton?.setAttribute('aria-label', 'Đóng ưu đãi');

    function stopTimer() {
        window.clearTimeout(timer);
    }

    function startTimer() {
        stopTimer();
        if (popup.classList.contains('pum-active') && !card.matches(':hover, :focus-within')) {
            timer = window.setTimeout(() => window.PUM.close(popupId), displayTime);
        }
    }

    $(popup).on('pumAfterOpen', startTimer);
    $(popup).on('pumBeforeClose', () => {
        stopTimer();
        restoreFocus = card.contains(document.activeElement);
    });
    $(popup).on('pumAfterClose', () => {
        const active = document.activeElement;
        if (restoreFocus && previousFocus?.isConnected && (active === document.body || card.contains(active))) {
            previousFocus.focus({ preventScroll: true });
        }
        previousFocus = null;
    });

    card.addEventListener('pointerenter', stopTimer);
    card.addEventListener('pointerleave', startTimer);
    card.addEventListener('focusin', (event) => {
        if (event.relatedTarget && !card.contains(event.relatedTarget)) {
            previousFocus = event.relatedTarget;
        }
        stopTimer();
    });
    card.addEventListener('focusout', () => window.requestAnimationFrame(startTimer));
});
