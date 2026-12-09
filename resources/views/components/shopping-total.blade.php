@props(['amount', 'units', 'label'])

<div class="rounded-t-xl bg-amerta-navy p-5 text-white sm:p-6">
    <div class="flex flex-wrap items-baseline justify-between gap-2">
        <h2 class="text-sm font-semibold">{{ $label }}</h2>
        <span class="motion-counter-bump text-sm text-white/80 tabular-nums" data-cart-total-units data-raw-units="{{ (int) $units }}">{{ $units }} unit</span>
    </div>
    <p class="motion-counter-bump mt-3 break-words text-3xl font-bold tracking-tight tabular-nums" data-cart-total-amount data-raw-amount="{{ (float) $amount }}">Rp {{ number_format((float) $amount, 0, ',', '.') }}</p>
</div>
