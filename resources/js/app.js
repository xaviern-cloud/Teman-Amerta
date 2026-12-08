

import Alpine from 'alpinejs';

window.Alpine = Alpine;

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
