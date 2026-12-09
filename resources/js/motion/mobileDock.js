/**
 * Mobile Adaptive Floating Bottom Navbar & Hold-for-Shortcut Controller (< 768px).
 * - Docks to bottom while scrolling content.
 * - Smoothly docks back to top header when reaching <footer> (with scroll-delta guard + short-page lock).
 * - Supports 380ms Hold-for-Shortcut with progress ring, haptic feedback, slide-to-select, & tap.
 */

export function initMobileAdaptiveDock() {
    const dock = document.querySelector('[data-mobile-dock]');
    const shortcutDock = document.querySelector('[data-mobile-shortcut-dock]');
    const backdrop = document.querySelector('[data-mobile-shortcut-backdrop]');
    const holdBtn = document.querySelector('[data-hold-trigger]');
    const holdRingCircle = holdBtn?.querySelector('.mobile-hold-ring circle');
    const footer = document.querySelector('footer.amerta-footer');

    if (!dock || !shortcutDock || !holdBtn) return;

    const mobileMq = window.matchMedia('(max-width: 767px)');
    const HOLD_DURATION_MS = 380;
    const RING_CIRCUMFERENCE = 138;

    let footerInView = false;
    let dockedTopAtScrollY = null;
    let shortPageLocked = false;
    let shortcutOpen = false;
    let isHolding = false;
    let holdTriggered = false;
    let holdRaf = null;
    let holdStartTime = 0;
    let startX = 0;
    let startY = 0;
    let activeSlideTarget = null;

    const evaluateShortPage = () => {
        if (!mobileMq.matches) return false;
        const docHeight = document.documentElement.scrollHeight;
        if (docHeight <= window.innerHeight + 180) return true;
        if (footer && window.scrollY < 10) {
            const rect = footer.getBoundingClientRect();
            if (rect.top <= window.innerHeight + 40) return true;
        }
        return false;
    };

    const applyDockState = () => {
        if (!mobileMq.matches) {
            document.body.classList.remove('has-mobile-bottom-dock');
            dock.classList.add('is-dock-hidden');
            closeShortcuts();
            return;
        }

        if (shortPageLocked || evaluateShortPage()) {
            shortPageLocked = true;
            document.body.classList.remove('has-mobile-bottom-dock');
            dock.classList.add('is-dock-hidden');
            closeShortcuts();
            return;
        }

        const shouldShowBottom = !footerInView && dockedTopAtScrollY === null;
        document.body.classList.toggle('has-mobile-bottom-dock', shouldShowBottom);
        dock.classList.toggle('is-dock-hidden', !shouldShowBottom);

        if (!shouldShowBottom && shortcutOpen) {
            closeShortcuts();
        }
    };

    function openShortcuts() {
        shortcutOpen = true;
        shortcutDock.classList.add('is-open');
        backdrop?.classList.add('is-open');
        shortcutDock.setAttribute('aria-hidden', 'false');
        holdBtn.setAttribute('aria-expanded', 'true');
    }

    function closeShortcuts() {
        shortcutOpen = false;
        shortcutDock.classList.remove('is-open');
        backdrop?.classList.remove('is-open');
        shortcutDock.setAttribute('aria-hidden', 'true');
        holdBtn.setAttribute('aria-expanded', 'false');
        clearHoveredShortcut();
    }

    function clearHoveredShortcut() {
        shortcutDock.querySelectorAll('[data-shortcut-item].is-hovered').forEach((el) => {
            el.classList.remove('is-hovered');
        });
        activeSlideTarget = null;
    }

    function resetHoldVisual() {
        isHolding = false;
        holdBtn.classList.remove('is-holding');
        if (holdRaf) {
            cancelAnimationFrame(holdRaf);
            holdRaf = null;
        }
        if (holdRingCircle) {
            holdRingCircle.style.setProperty('--hold-offset', String(RING_CIRCUMFERENCE));
        }
    }

    // Observe footer intersection with scroll-delta lock to prevent header-height oscillation
    if (footer && 'IntersectionObserver' in window) {
        const observer = new IntersectionObserver((entries) => {
            const entry = entries[0];
            if (!entry || shortPageLocked) return;

            if (entry.isIntersecting) {
                footerInView = true;
                dockedTopAtScrollY = window.scrollY;
                applyDockState();
            } else {
                footerInView = false;
                if (dockedTopAtScrollY !== null && window.scrollY < dockedTopAtScrollY - 60) {
                    dockedTopAtScrollY = null;
                    applyDockState();
                }
            }
        }, { threshold: 0.01, rootMargin: '0px 0px 44px 0px' });

        observer.observe(footer);
    }

    window.addEventListener('scroll', () => {
        if (!mobileMq.matches || shortPageLocked) return;
        if (dockedTopAtScrollY !== null && !footerInView && window.scrollY < dockedTopAtScrollY - 60) {
            dockedTopAtScrollY = null;
            applyDockState();
        }
    }, { passive: true });

    mobileMq.addEventListener('change', () => {
        shortPageLocked = false;
        dockedTopAtScrollY = null;
        applyDockState();
    });
    window.addEventListener('resize', () => {
        shortPageLocked = evaluateShortPage();
        applyDockState();
    });
    window.addEventListener('pageshow', () => {
        shortPageLocked = evaluateShortPage();
        dockedTopAtScrollY = null;
        applyDockState();
    });

    shortPageLocked = evaluateShortPage();
    applyDockState();

    // Prevent native context menu on hold button
    holdBtn.addEventListener('contextmenu', (e) => e.preventDefault());

    holdBtn.addEventListener('pointerdown', (e) => {
        if (!mobileMq.matches) return;
        isHolding = true;
        holdTriggered = false;
        startX = e.clientX;
        startY = e.clientY;
        holdStartTime = performance.now();
        holdBtn.classList.add('is-holding');

        const step = (now) => {
            if (!isHolding) return;
            const elapsed = now - holdStartTime;
            const progress = Math.min(1, elapsed / HOLD_DURATION_MS);

            if (holdRingCircle) {
                const offset = RING_CIRCUMFERENCE * (1 - progress);
                holdRingCircle.style.setProperty('--hold-offset', offset.toFixed(1));
            }

            if (progress >= 1) {
                holdTriggered = true;
                resetHoldVisual();
                navigator.vibrate?.(20);
                openShortcuts();
                return;
            }

            holdRaf = requestAnimationFrame(step);
        };

        holdRaf = requestAnimationFrame(step);
    });

    window.addEventListener('pointermove', (e) => {
        if (isHolding && !holdTriggered) {
            const dist = Math.hypot(e.clientX - startX, e.clientY - startY);
            if (dist > 14) {
                resetHoldVisual();
            }
            return;
        }

        if (shortcutOpen && holdTriggered) {
            const el = document.elementFromPoint(e.clientX, e.clientY)?.closest('[data-shortcut-item]');
            if (el !== activeSlideTarget) {
                clearHoveredShortcut();
                if (el) {
                    el.classList.add('is-hovered');
                    activeSlideTarget = el;
                }
            }
        }
    }, { passive: true });

    const finishPointer = () => {
        if (holdTriggered && shortcutOpen && activeSlideTarget) {
            const target = activeSlideTarget;
            holdTriggered = false;
            closeShortcuts();
            target.click();
            return;
        }

        if (isHolding && !holdTriggered) {
            resetHoldVisual();
            if (shortcutOpen) {
                closeShortcuts();
            } else {
                openShortcuts();
            }
            return;
        }

        holdTriggered = false;
        resetHoldVisual();
    };

    window.addEventListener('pointerup', finishPointer);
    window.addEventListener('pointercancel', () => {
        holdTriggered = false;
        resetHoldVisual();
    });

    backdrop?.addEventListener('click', closeShortcuts);

    shortcutDock.querySelectorAll('[data-shortcut-item]').forEach((item) => {
        item.addEventListener('click', () => {
            const action = item.dataset.shortcutAction;
            closeShortcuts();

            if (action === 'search') {
                const searchInput = document.querySelector('.shop-header-search input, [data-global-search-input], input[type="search"]');
                if (searchInput) {
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                    window.setTimeout(() => searchInput.focus(), 220);
                }
            } else if (action === 'theme') {
                document.querySelector('[data-theme-toggle]')?.click();
            }
        });
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && shortcutOpen) {
            closeShortcuts();
            holdBtn.focus();
        }
    });
}
