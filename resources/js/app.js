

import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();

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
