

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

// Tactile click ripple on buttons and CTA links
document.addEventListener('pointerdown', (event) => {
    const target = event.target.closest('.amerta-btn, .intro-actions a');
    if (!target || target.disabled) return;
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

    if (getComputedStyle(target).position === 'static') {
        target.style.position = 'relative';
    }
    target.style.overflow = 'hidden';

    const rect = target.getBoundingClientRect();
    const size = Math.max(rect.width, rect.height);
    const ripple = document.createElement('span');
    ripple.className = 'amerta-ripple';
    ripple.style.width = ripple.style.height = `${size}px`;
    ripple.style.left = `${event.clientX - rect.left - size / 2}px`;
    ripple.style.top = `${event.clientY - rect.top - size / 2}px`;
    target.appendChild(ripple);
    ripple.addEventListener('animationend', () => ripple.remove(), { once: true });
});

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
