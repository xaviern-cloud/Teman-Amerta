

import Alpine from 'alpinejs';
import { registerMotionSystem } from './motion';

window.Alpine = Alpine;
registerMotionSystem(Alpine);

Alpine.data('websiteSearch', (endpoint) => ({
    query: '',
    open: false,
    loading: false,
    failed: false,
    results: [],
    active: -1,
    revision: 0,
    init() {
        this.query = this.$refs.input.getAttribute('value') ?? '';
    },
    show() {
        if (this.open) return;
        this.open = true;
        this.load();
    },
    async load() {
        if (!this.open) return;
        const request = ++this.revision;
        this.loading = true;
        this.failed = false;
        this.active = -1;
        const url = new URL(endpoint);
        url.searchParams.set('q', this.query);

        try {
            const response = await fetch(url, { headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error('Pencarian gagal');
            const data = await response.json();
            if (request === this.revision) this.results = data.results;
        } catch {
            if (request === this.revision) {
                this.failed = true;
                this.results = [];
            }
        } finally {
            if (request === this.revision) this.loading = false;
        }
    },
    select(direction) {
        if (!this.open) return this.show();
        if (this.loading || !this.results.length) return;
        const length = this.results.length;
        this.active = this.active < 0 ? (direction > 0 ? 0 : length - 1) : (this.active + direction + length) % length;
        document.getElementById('website-option-' + this.active)?.scrollIntoView({ block: 'nearest' });
    },
    clear() {
        this.query = '';
        this.$refs.input.focus();
        this.load();
    },
    close(focus) {
        if (!this.open) return;
        if (focus) this.$refs.input.focus();
        this.open = false;
        this.loading = false;
        this.active = -1;
        this.revision++;
    },
    shortcut(event) {
        if (!(event.ctrlKey || event.metaKey) || event.key.toLowerCase() !== 'k'
            || event.target.closest?.('input, textarea, select, [contenteditable="true"]')) return;
        event.preventDefault();
        this.$refs.input.focus();
    },
}));

Alpine.start();

function openFaqAtHash() {
    const id = location.hash.slice(1);
    if (!/^faq-\d+$/.test(id)) return;
    const faq = document.getElementById(id);
    if (faq instanceof HTMLDetailsElement) faq.open = true;
}
openFaqAtHash();
window.addEventListener('hashchange', openFaqAtHash);

document.querySelectorAll('[data-product-image]').forEach((image) => {
    const fallback = image.previousElementSibling;
    const showFallback = () => {
        image.hidden = true;
        fallback.removeAttribute('aria-hidden');
    };
    fallback.setAttribute('aria-hidden', 'true');
    image.addEventListener('error', showFallback, { once: true });
    if (image.complete && image.naturalWidth === 0) showFallback();
});

const productForm = document.querySelector('[data-product-options]');
if (productForm) {
    const { id_batch_produk: batch, id_varian: variant, jumlah: quantity } = productForm.elements;
    const help = productForm.querySelector('#quantity-help');
    const quote = productForm.querySelector('[data-quote]');
    const rupiah = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 });

    function updateQuote() {
        const choice = variant?.selectedOptions[0];
        const hasPrice = !variant || Boolean(choice?.value);
        const stock = variant ? choice?.dataset.stock : productForm.dataset.stock;
        const limit = Math.min(99, Number(batch.selectedOptions[0].dataset.remaining),
            stock == null || stock === '' ? 99 : Number(stock));
        const price = Number(variant ? choice?.dataset.price : productForm.dataset.price);
        quantity.max = String(limit);
        const tooMany = quantity.valueAsNumber > limit;
        const message = limit === 0 ? 'Jatah untuk pilihan ini sudah ada di keranjang.'
            : tooMany ? `Jumlah melebihi batas. Kamu bisa menambahkan hingga ${limit} unit.`
            : hasPrice ? `Bisa ditambahkan hingga ${limit} unit.` : 'Pilih ukuran atau varian untuk melihat subtotal.';
        quantity.setCustomValidity(limit === 0 || tooMany ? message : '');
        help.textContent = message;
        productForm.querySelector('[data-view-cart]').hidden = limit !== 0;
        const valid = hasPrice && quantity.validity.valid;
        quote.hidden = !valid;
        quote.querySelector('output').value = valid ? 'Rp ' + rupiah.format(price * quantity.valueAsNumber) : '';
    }

    productForm.addEventListener('input', updateQuote);
    window.addEventListener('pageshow', updateQuote);
    updateQuote();
}

const checkoutLink = document.querySelector('[data-cart-checkout]');
checkoutLink?.addEventListener('click', (event) => {
    const pending = [...document.querySelectorAll('[data-exact-quantity] input[name="jumlah"]')]
        .find(input => input.value !== input.defaultValue);
    if (!pending) return;

    event.preventDefault();
    pending.closest('details').open = true;
    const message = document.querySelector('[data-unsaved-message]');
    pending.form.after(message);
    message.hidden = false;
    pending.focus();
});

const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

// Tactile click ripple on buttons, CTA links, and interactive cards
document.addEventListener('pointerdown', (event) => {
    const target = event.target.closest('.amerta-btn, .intro-actions a, .interactive-card, .shop-card, .shop-category-link');
    if (!target || target.disabled || prefersReducedMotion.matches) return;

    const isCard = target.classList.contains('interactive-card')
        || target.classList.contains('shop-card')
        || target.classList.contains('shop-category-link');

    if (getComputedStyle(target).position === 'static') {
        target.style.position = 'relative';
    }

    let host = target;
    if (isCard) {
        host = target.querySelector(':scope > .amerta-ripple-layer');
        if (!host) {
            host = document.createElement('span');
            host.className = 'amerta-ripple-layer';
            host.setAttribute('aria-hidden', 'true');
            target.prepend(host);
        }
    } else {
        target.style.overflow = 'hidden';
    }

    const rect = target.getBoundingClientRect();
    const size = Math.max(rect.width, rect.height);
    const ripple = document.createElement('span');
    ripple.className = 'amerta-ripple';
    ripple.style.width = ripple.style.height = `${size}px`;
    ripple.style.left = `${event.clientX - rect.left - size / 2}px`;
    ripple.style.top = `${event.clientY - rect.top - size / 2}px`;
    host.appendChild(ripple);
    ripple.addEventListener('animationend', () => ripple.remove(), { once: true });
});

// Subtle 3D tilt (max 3.5deg) and radial spotlight cursor for desktop pointer devices
if (!prefersReducedMotion.matches && window.matchMedia('(hover: hover) and (pointer: fine)').matches) {
    const MAX_TILT_DEG = 3.5;

    document.querySelectorAll('.interactive-card, .shop-card, .intro-batch').forEach((card) => {
        const enableTilt = card.hasAttribute('data-tilt')
            || card.classList.contains('shop-card')
            || card.classList.contains('intro-batch');
        let rafId = null;

        card.addEventListener('pointermove', (event) => {
            if (event.pointerType && event.pointerType !== 'mouse') return;
            if (rafId) cancelAnimationFrame(rafId);

            const clientX = event.clientX;
            const clientY = event.clientY;

            rafId = requestAnimationFrame(() => {
                const rect = card.getBoundingClientRect();
                if (!rect.width || !rect.height) return;

                const px = Math.min(1, Math.max(0, (clientX - rect.left) / rect.width));
                const py = Math.min(1, Math.max(0, (clientY - rect.top) / rect.height));

                card.style.setProperty('--spotlight-x', `${(px * 100).toFixed(1)}%`);
                card.style.setProperty('--spotlight-y', `${(py * 100).toFixed(1)}%`);
                card.style.setProperty('--mouse-x', `${(px * 100).toFixed(1)}%`);
                card.style.setProperty('--mouse-y', `${(py * 100).toFixed(1)}%`);
                card.style.setProperty('--spotlight-opacity', '1');

                if (enableTilt) {
                    const tiltX = ((0.5 - py) * 2 * MAX_TILT_DEG).toFixed(2);
                    const tiltY = ((px - 0.5) * 2 * MAX_TILT_DEG).toFixed(2);
                    card.style.setProperty('--tilt-x', `${tiltX}deg`);
                    card.style.setProperty('--tilt-y', `${tiltY}deg`);
                }
            });
        });

        const resetCard = () => {
            if (rafId) cancelAnimationFrame(rafId);
            card.style.setProperty('--tilt-x', '0deg');
            card.style.setProperty('--tilt-y', '0deg');
            card.style.setProperty('--spotlight-opacity', '0');
        };

        card.addEventListener('pointerleave', resetCard);
        card.addEventListener('pointercancel', resetCard);
    });
}

// Staggered viewport entrance animation using IntersectionObserver
if (!prefersReducedMotion.matches && 'IntersectionObserver' in window) {
    const revealTargets = [];

    document.querySelectorAll('[data-stagger-grid]').forEach((grid) => {
        const items = grid.querySelectorAll(':scope > .interactive-card, :scope > [data-reveal-card]');
        items.forEach((item, index) => {
            item.setAttribute('data-reveal-card', '');
            const delayMs = (index % 8) * 55;
            item.style.setProperty('--stagger-delay', `${delayMs}ms`);
            revealTargets.push({ el: item, delayMs });
        });
    });

    document.querySelectorAll('[data-reveal-card]').forEach((item) => {
        if (!item.style.getPropertyValue('--stagger-delay')) {
            item.style.setProperty('--stagger-delay', '0ms');
            revealTargets.push({ el: item, delayMs: 0 });
        }
    });

    if (revealTargets.length > 0) {
        document.documentElement.classList.add('js-reveal-ready');
        const delayMap = new WeakMap(revealTargets.map(({ el, delayMs }) => [el, delayMs]));

        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;
                const el = entry.target;
                const delayMs = delayMap.get(el) ?? 0;
                el.classList.add('is-revealed');
                observer.unobserve(el);

                window.setTimeout(() => {
                    el.style.setProperty('--stagger-delay', '0ms');
                }, 520 + delayMs);
            });
        }, { threshold: 0.08, rootMargin: '0px 0px -24px 0px' });

        revealTargets.forEach(({ el }) => observer.observe(el));
    }
}

// Auto-attach dismiss button to non-countdown status flash banners
document.querySelectorAll('[role="status"]:not([x-show])').forEach((banner) => {
    if (banner.dataset.dismissReady) return;
    banner.dataset.dismissReady = '1';
    banner.classList.add('amerta-notify', 'pr-10', 'relative');

    const closeBtn = document.createElement('button');
    closeBtn.type = 'button';
    closeBtn.setAttribute('aria-label', 'Tutup notifikasi');
    closeBtn.className = 'amerta-notify-close';
    closeBtn.textContent = '×';
    closeBtn.addEventListener('click', () => {
        banner.classList.add('is-leaving');
        banner.addEventListener('animationend', () => banner.remove(), { once: true });
    });
    banner.appendChild(closeBtn);
});

// Celestial theme switcher toast (crescent moon + stars / sunburst + cloud)
let celestialTimer = null;
const showCelestialTransition = (isDark) => {
    if (prefersReducedMotion.matches) return;
    let toast = document.getElementById('amerta-celestial-toast');
    if (!toast) {
        toast = document.createElement('div');
        toast.id = 'amerta-celestial-toast';
        toast.className = 'amerta-celestial-toast';
        toast.setAttribute('aria-hidden', 'true');
        toast.innerHTML = `
            <span class="amerta-celestial-scene">
                <svg class="celestial-dark h-7 w-8" viewBox="0 0 36 28" fill="none">
                    <path class="celestial-moon" d="M20.5 5.5A8.5 8.5 0 1 0 28.5 18.2A7 7 0 0 1 20.5 5.5Z" fill="#FFE259" stroke="#FFE259" stroke-width="1.4" stroke-linejoin="round"/>
                    <path class="celestial-star-1" d="M7 6l1 2.2L10.2 9 8 10l-1 2.2L6 10l-2.2-1L6 8.2Z" fill="#FFE259"/>
                    <circle class="celestial-star-2" cx="29" cy="7" r="1.4" fill="#F49AC2"/>
                </svg>
                <svg class="celestial-light h-7 w-8" viewBox="0 0 36 28" fill="none">
                    <g class="celestial-sun">
                        <circle cx="15" cy="13" r="5.5" fill="#F59E0B" stroke="#153373" stroke-width="1.5"/>
                        <path d="M15 3v2.5M15 20.5V23M5 13h2.5M22.5 13H25M7.9 5.9l1.8 1.8M20.3 18.3l1.8 1.8M22.1 5.9l-1.8 1.8M9.7 18.3l-1.8 1.8" stroke="#153373" stroke-width="1.6" stroke-linecap="round"/>
                    </g>
                    <path class="celestial-cloud" d="M17 22h11.5a3 3 0 0 0 .4-5.97A4.2 4.2 0 0 0 21 15a3.5 3.5 0 0 0-3.5 3.5c0 .18.02.35.04.52A2.5 2.5 0 0 0 17 22Z" fill="#FFFFFF" stroke="#153373" stroke-width="1.5" stroke-linejoin="round"/>
                </svg>
            </span>
            <span class="text-xs font-extrabold tracking-tight" data-celestial-label></span>
        `;
        document.body.appendChild(toast);
    }

    toast.classList.toggle('is-dark-scene', isDark);
    const label = toast.querySelector('[data-celestial-label]');
    if (label) label.textContent = isDark ? 'Mode Malam Aktif' : 'Mode Terang Aktif';

    toast.classList.remove('is-active');
    void toast.offsetWidth;
    toast.classList.add('is-active');

    if (celestialTimer) window.clearTimeout(celestialTimer);
    celestialTimer = window.setTimeout(() => {
        toast.classList.remove('is-active');
    }, 880);
};

// Dark mode toggle with localStorage persistence and system preference sync
const themeButtons = document.querySelectorAll('[data-theme-toggle]');
if (themeButtons.length > 0) {
    const syncThemeButtons = (isDark) => {
        document.documentElement.classList.toggle('dark', isDark);
        document.documentElement.dataset.theme = isDark ? 'dark' : 'light';
        themeButtons.forEach((btn) => {
            btn.setAttribute('aria-pressed', String(isDark));
            btn.setAttribute('aria-label', isDark ? 'Aktifkan mode terang' : 'Aktifkan mode gelap');
        });
    };

    syncThemeButtons(document.documentElement.classList.contains('dark'));

    themeButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            const nextDark = !document.documentElement.classList.contains('dark');
            syncThemeButtons(nextDark);
            showCelestialTransition(nextDark);
            try {
                localStorage.setItem('amerta-theme', nextDark ? 'dark' : 'light');
            } catch (_) {}
        });
    });

    window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', (event) => {
        try {
            if (!localStorage.getItem('amerta-theme')) {
                syncThemeButtons(event.matches);
            }
        } catch (_) {}
    });
}

// Floating liquid morphing pill indicator for main navigation (multi-page via sessionStorage)
const liquidNav = document.querySelector('[data-liquid-nav]');
if (liquidNav) {
    const NAV_STORAGE_KEY = 'amerta-liquid-nav-rect';
    const pill = liquidNav.querySelector('[data-nav-liquid-pill]');
    const pillRipple = liquidNav.querySelector('[data-nav-liquid-ripple]');
    const activeTab = liquidNav.querySelector('.shop-header-tab[aria-current]');
    const tabs = liquidNav.querySelectorAll('.shop-header-tab');

    const measureTab = (tab) => {
        if (!tab) return null;
        const navRect = liquidNav.getBoundingClientRect();
        const tabRect = tab.getBoundingClientRect();
        return {
            left: Math.round((tabRect.left - navRect.left) * 10) / 10,
            top: Math.round((tabRect.top - navRect.top) * 10) / 10,
            width: Math.round(tabRect.width * 10) / 10,
            height: Math.round(tabRect.height * 10) / 10,
        };
    };

    const applyPillRect = (rect) => {
        if (!pill || !rect) return;
        pill.style.width = `${rect.width}px`;
        pill.style.height = `${rect.height}px`;
        pill.style.transform = `translate3d(${rect.left}px, ${rect.top}px, 0)`;
        pill.style.opacity = '1';
    };

    const triggerWaterRipple = () => {
        if (!pillRipple || prefersReducedMotion.matches) return;
        pillRipple.classList.remove('is-rippling');
        void pillRipple.offsetWidth;
        pillRipple.classList.add('is-rippling');
    };

    if (pill && activeTab) {
        liquidNav.classList.add('has-liquid-pill');
        const targetRect = measureTab(activeTab);

        let prevRect = null;
        try {
            const raw = sessionStorage.getItem(NAV_STORAGE_KEY);
            sessionStorage.removeItem(NAV_STORAGE_KEY);
            if (raw) prevRect = JSON.parse(raw);
        } catch (_) {}

        const hasMoved = prevRect
            && targetRect
            && (Math.abs(prevRect.left - targetRect.left) > 2 || Math.abs(prevRect.top - targetRect.top) > 2);

        if (hasMoved && !prefersReducedMotion.matches) {
            pill.classList.remove('is-liquid-animating', 'is-liquid-stretching');
            applyPillRect(prevRect);
            pill.getBoundingClientRect();

            requestAnimationFrame(() => {
                requestAnimationFrame(() => {
                    pill.classList.add('is-liquid-animating', 'is-liquid-stretching');
                    applyPillRect(targetRect);
                    triggerWaterRipple();

                    window.setTimeout(() => {
                        pill.classList.remove('is-liquid-stretching');
                    }, 560);
                });
            });
        } else {
            applyPillRect(targetRect);
            requestAnimationFrame(() => {
                pill.classList.add('is-liquid-animating');
            });
        }

        // Recalculate on layout/viewport resize
        const syncResize = () => {
            const updated = measureTab(activeTab);
            if (!updated) return;
            pill.classList.remove('is-liquid-stretching');
            applyPillRect(updated);
        };

        if ('ResizeObserver' in window) {
            const ro = new ResizeObserver(syncResize);
            ro.observe(liquidNav);
        }
        window.addEventListener('resize', syncResize);
    }

    // Save current pill coordinates before navigating to another route
    tabs.forEach((tab) => {
        tab.addEventListener('pointerdown', () => {
            triggerWaterRipple();
        });

        tab.addEventListener('click', () => {
            const originRect = measureTab(activeTab || tab);
            if (!originRect) return;
            try {
                sessionStorage.setItem(NAV_STORAGE_KEY, JSON.stringify(originRect));
            } catch (_) {}
        });
    });
}

// Scroll-triggered Typography Flow & Elastic Box Pop-up (.anim-text-flow, .anim-box-popup)
const flowNodes = document.querySelectorAll('.anim-text-flow, .anim-box-popup');
if (flowNodes.length > 0 && !prefersReducedMotion.matches && 'IntersectionObserver' in window) {
    document.documentElement.classList.add('js-flow-ready');
    const seenFlow = new WeakSet();

    const flowObserver = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            const el = entry.target;
            if (entry.isIntersecting) {
                seenFlow.add(el);
                el.classList.remove('is-out-view');
                el.classList.add('is-in-view');
            } else if (seenFlow.has(el) && el.classList.contains('anim-text-flow')) {
                el.classList.remove('is-in-view');
                el.classList.add('is-out-view');
            }
        });
    }, { threshold: 0.12, rootMargin: '0px 0px -16px 0px' });

    flowNodes.forEach((node) => flowObserver.observe(node));
}

// Global Page Loading Progress Bar, Context-Aware Skeletons & Smooth Page Transitions
const topProgress = document.getElementById('amerta-top-progress');
const preloader = document.getElementById('amerta-preloader');
const pageMain = document.querySelector('.amerta-page-main');
const routeSkeleton = document.getElementById('amerta-route-skeleton');

const resolveSkeletonVariant = (pathname = '') => {
    const path = pathname.toLowerCase();
    if (path === '/' || path === '') return 'home';
    if (path.startsWith('/admin')) return 'admin';
    if (path.includes('/produk/')) return 'detail';
    if (path.includes('/keranjang') || path.includes('/checkout') || path.includes('/lacak') || path.includes('/pesanan')) return 'order';
    if (path.includes('/panduan') || path.includes('/custom')) return 'guide';
    if (path.includes('/katalog')) return 'catalog';
    return 'catalog';
};

const showRouteSkeleton = (pathname = '') => {
    if (!routeSkeleton) return;
    routeSkeleton.dataset.activeVariant = resolveSkeletonVariant(pathname);
    routeSkeleton.classList.add('is-active');
};

const hideRouteSkeleton = () => {
    if (routeSkeleton) {
        routeSkeleton.classList.remove('is-active');
    }
    const catalogView = document.querySelector('[data-catalog-view]');
    const catalogSkeleton = document.getElementById('amerta-catalog-skeleton');
    if (catalogView) catalogView.classList.remove('hidden');
    if (catalogSkeleton) catalogSkeleton.classList.add('hidden');
};

const startTopProgress = () => {
    if (!topProgress) return;
    topProgress.classList.add('is-running');
    topProgress.style.width = '28%';
    requestAnimationFrame(() => {
        topProgress.style.width = '76%';
    });
};

const finishTopProgress = () => {
    if (preloader) {
        preloader.classList.add('is-done');
    }
    if (topProgress) {
        topProgress.classList.remove('is-running');
        topProgress.style.width = '0%';
    }
    if (pageMain) {
        pageMain.classList.remove('is-exiting');
    }
    hideRouteSkeleton();
};

const initProductImageSkeletons = () => {
    document.querySelectorAll('img[data-product-image]').forEach((img) => {
        const skeleton = img.parentElement?.querySelector('.product-photo-skeleton');
        const markLoaded = () => {
            img.classList.add('is-loaded');
            if (skeleton) skeleton.classList.add('is-hidden');
        };
        const markError = () => {
            img.style.display = 'none';
            if (skeleton) skeleton.classList.add('is-hidden');
        };

        if (img.complete) {
            if (img.naturalWidth > 0) markLoaded();
            else markError();
        } else {
            img.addEventListener('load', markLoaded, { once: true });
            img.addEventListener('error', markError, { once: true });
        }
    });
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
        finishTopProgress();
        initProductImageSkeletons();
    }, { once: true });
} else {
    finishTopProgress();
    initProductImageSkeletons();
}

window.addEventListener('pageshow', (event) => {
    if (event.persisted) {
        finishTopProgress();
        document.querySelectorAll('.amerta-cta-feedback').forEach((el) => el.remove());
    }
});

// Catalog Filter / Sort / Search Skeleton Feedback
const showCatalogLoadingSkeleton = () => {
    const catalogView = document.querySelector('[data-catalog-view]');
    const catalogSkeleton = document.getElementById('amerta-catalog-skeleton');
    startTopProgress();
    if (catalogView && catalogSkeleton) {
        catalogView.classList.add('hidden');
        catalogSkeleton.classList.remove('hidden');
    } else {
        showRouteSkeleton('/katalog');
    }
};

document.querySelectorAll('form[action*="katalog"]').forEach((form) => {
    form.addEventListener('submit', showCatalogLoadingSkeleton);
    form.querySelectorAll('select').forEach((sel) => {
        sel.addEventListener('change', showCatalogLoadingSkeleton);
    });
});

// Primary CTA Micro-Interactions (Shopping Bag & Delivery Truck + Radar Scan) before navigation
document.querySelectorAll('a[data-cta-action]').forEach((link) => {
    link.addEventListener('click', (event) => {
        if (event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        if (link.target === '_blank' || prefersReducedMotion.matches) return;

        const action = link.dataset.ctaAction;
        const href = link.getAttribute('href');
        if (!href) return;

        event.preventDefault();
        startTopProgress();

        link.querySelectorAll('.amerta-cta-feedback').forEach((el) => el.remove());
        const badge = document.createElement('span');
        badge.className = 'amerta-cta-feedback';
        badge.setAttribute('aria-hidden', 'true');

        if (action === 'catalog') {
            badge.innerHTML = `
                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none">
                    <circle class="cta-bag-dot" cx="12" cy="7" r="2.2" fill="#A43369"/>
                    <g class="cta-bag-icon">
                        <path d="M5 9h14l-1.2 11H6.2L5 9Z" fill="#FFFFFF" stroke="#153373" stroke-width="2" stroke-linejoin="round"/>
                        <path d="M9 9V6.5a3 3 0 0 1 6 0V9" stroke="#153373" stroke-width="2" stroke-linecap="round"/>
                    </g>
                </svg>
                <span>Membuka katalog...</span>
            `;
        } else {
            badge.innerHTML = `
                <svg class="h-4 w-5 shrink-0" viewBox="0 0 28 24" fill="none">
                    <g class="cta-truck-icon">
                        <rect x="2" y="8" width="12" height="9" rx="1.5" fill="#FFFFFF" stroke="#153373" stroke-width="1.8"/>
                        <path d="M14 11h4.5l2.5 3v3h-7v-6Z" fill="#F49AC2" stroke="#153373" stroke-width="1.8" stroke-linejoin="round"/>
                        <circle cx="6.5" cy="18.5" r="1.8" fill="#153373"/>
                        <circle cx="17.5" cy="18.5" r="1.8" fill="#153373"/>
                    </g>
                    <g class="cta-radar-icon">
                        <circle cx="22" cy="6.5" r="3.2" fill="#FFE259" stroke="#153373" stroke-width="1.6"/>
                        <path d="m24.3 8.8 2 2" stroke="#153373" stroke-width="1.8" stroke-linecap="round"/>
                    </g>
                </svg>
                <span>Melacak pesanan...</span>
            `;
        }

        link.appendChild(badge);
        requestAnimationFrame(() => badge.classList.add('is-visible'));

        const delay = action === 'track' ? 560 : 500;
        window.setTimeout(() => {
            if (pageMain) pageMain.classList.add('is-exiting');
            try {
                const targetUrl = new URL(href, window.location.href);
                showRouteSkeleton(targetUrl.pathname);
            } catch (_) {}
            window.location.assign(href);
        }, delay);
    });
});

// Smooth internal page exit transition
document.addEventListener('click', (event) => {
    const link = event.target.closest('a[href]');
    if (!link) return;
    if (event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    if (link.hasAttribute('data-cta-action') || link.hasAttribute('data-no-transition')) return;
    if (link.target === '_blank' || link.hasAttribute('download')) return;

    const rawHref = link.getAttribute('href');
    if (!rawHref || rawHref.startsWith('#') || rawHref.startsWith('mailto:') || rawHref.startsWith('tel:') || rawHref.startsWith('javascript:')) return;

    let url;
    try {
        url = new URL(link.href, window.location.href);
    } catch (_) {
        return;
    }
    if (url.origin !== window.location.origin) return;
    if (url.pathname === window.location.pathname && url.search === window.location.search && url.hash) return;

    event.preventDefault();
    startTopProgress();

    if (!prefersReducedMotion.matches && pageMain) {
        pageMain.classList.add('is-exiting');
        showRouteSkeleton(url.pathname);
        window.setTimeout(() => {
            window.location.assign(link.href);
        }, 190);
    } else {
        showRouteSkeleton(url.pathname);
        window.location.assign(link.href);
    }
});
