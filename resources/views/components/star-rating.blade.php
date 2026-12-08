@props(['name' => 'rating', 'value' => null, 'legend' => 'Rating'])

<fieldset>
    <legend class="text-sm font-semibold text-amerta-navy">{{ $legend }}</legend>
    <div class="rating-options mt-1 inline-flex gap-1.5">
        @foreach ([1 => 'Sangat Buruk', 2 => 'Kurang Baik', 3 => 'Cukup', 4 => 'Baik', 5 => 'Sangat Baik'] as $star => $label)
            <label class="rating-option cursor-pointer rounded p-1 text-2xl leading-none text-slate-500">
                <input type="radio" class="sr-only" name="{{ $name }}" value="{{ $star }}" required @checked((int) $value === $star)>
                <span aria-hidden="true">★</span>
                <span class="sr-only">{{ $star }} bintang – {{ $label }}</span>
            </label>
        @endforeach
    </div>
</fieldset>
