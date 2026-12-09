/**
 * Consistent Mobile Floating Bottom Navbar & Hold-for-Shortcut Controller (< 768px).
 * - Always-on floating bottom dock on mobile across all scroll positions & pages.
 * - Sliding yellow active pill indicator (multi-page via sessionStorage + ResizeObserver).
 * - 380ms Hold-for-Shortcut with progress ring, haptic feedback, slide-to-select, & tap.
 */

export function initMobileAdaptiveDock() {
    const dock = document.querySelector('[data-mobile-dock]');
    const dockPill = dock?.querySelector('[data-mobile-dock-pill]');
    const activeDockItem = dock?.querySelector('.mobile-dock-item[aria-current="page"]');
    const dockItems = dock?.querySelectorAll('.mobile-dock-item') ?? [];
    const shortcutDock = document.querySelector('[data-mobile-shortcut-dock]');
    const backdrop = document.querySelector('[data-mobile-shortcut-backdrop]');
    const holdBtn = document.querySelector('[data-hold-trigger]');
    const holdRingCircle = holdBtn?.querySelector('.mobile-hold-ring circle');

    if (!dock || !shortcutDock || !holdBtn) return;

    const mobileMq = window.matchMedia('(max-width: 767px)');
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const DOCK_STORAGE_KEY = 'amerta-mobile-dock-rect';
    const HOLD_DURATION_MS = 380;
    const RING_CIRCUMFERENCE = 138;

    let shortcutOpen = false;
    let isHolding = false;
    let holdTriggered = false;
    let holdRaf = null;
    let holdStartTime = 0;
    let startX = 0;
    let startY = 0;
    let activeSlideTarget = null;

    const measureItem = (el) => {
        if (!el) return null;
        const dr = dock.getBoundingClientRect();
        const ir = el.getBoundingClientRect();
        return {
            left: Math.round((ir.left - dr.left) * 10) / 10,
            top: Math.round((ir.top - dr.top) * 10) / 10,
            width: Math.round(ir.width * 10) / 10,
            height: Math.round(ir.height * 10) / 10,
        };
    };

    const applyPill = (rect) => {
        if (!dockPill || !rect) return;
        dockPill.style.width = `${rect.width}px`;
        dockPill.style.height = `${rect.height}px`;
        dockPill.style.transform = `translate3d(${rect.left}px, ${rect.top}px, 0)`;
        dockPill.style.opacity = '1';
    };

    const syncDockPill = (animateFromStorage = false) => {
        if (!mobileMq.matches || !dockPill || !activeDockItem) return;
        dock.classList.add('has-dock-pill');
        const target = measureItem(activeDockItem);
        if (!target || target.width === 0) return;

        if (animateFromStorage && !reducedMotion.matches) {
            try {
                const raw = sessionStorage.getItem(DOCK_STORAGE_KEY);
                sessionStorage.removeItem(DOCK_STORAGE_KEY);
                if (raw) {
                    const prev = JSON.parse(raw);
                    if (prev && Math.abs(prev.left - target.left) > 2) {
                        dockPill.style.transition = 'none';
                        applyPill(prev);
                        dockPill.getBoundingClientRect();
                        requestAnimationFrame(() => {
                            dockPill.style.transition = '';
                            applyPill(target);
                        });
                        return;
                    }
                }
            } catch (_) {}
        }

        applyPill(target);
    };

    dockItems.forEach((item) => {
        item.addEventListener('click', () => {
            const origin = measureItem(activeDockItem || item);
            if (!origin) return;
            try {
                sessionStorage.setItem(DOCK_STORAGE_KEY, JSON.stringify(origin));
            } catch (_) {}
        });
    });

    if ('ResizeObserver' in window) {
        new ResizeObserver(() => syncDockPill(false)).observe(dock);
    }

    mobileMq.addEventListener('change', (e) => {
        if (!e.matches) {
            closeShortcuts();
        } else {
            syncDockPill(false);
        }
    });
    window.addEventListener('resize', () => syncDockPill(false));
    window.addEventListener('pageshow', () => syncDockPill(false));
    syncDockPill(true);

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

    holdBtn.addEventListener('contextmenu', (e) => e.preventDefault());

    holdBtn.addEventListener('pointerdown', () => {
        if (!mobileMq.matches) return;
        isHolding = true;
        holdTriggered = false;
        holdStartTime = performance.now();
        holdBtn.classList.add('is-holding');

        const step = (now) => {
            if (!isHolding) return;
            const progress = Math.min(1, (now - holdStartTime) / HOLD_DURATION_MS);

            if (holdRingCircle) {
                holdRingCircle.style.setProperty('--hold-offset', (RING_CIRCUMFERENCE * (1 - progress)).toFixed(1));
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

    holdBtn.addEventListener('pointerdown', (e) => {
        startX = e.clientX;
        startY = e.clientY;
    });

    window.addEventListener('pointermove', (e) => {
        if (isHolding && !holdTriggered) {
            if (Math.hypot(e.clientX - startX, e.clientY - startY) > 14) {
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
