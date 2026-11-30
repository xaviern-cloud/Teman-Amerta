@props(['name', 'label', 'type' => 'text', 'hint' => null])
<div>
    <label for="{{ $name }}" class="block text-sm font-semibold">{{ $label }}</label>
    <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" required {{ $attributes->class('account-input') }}
        @if ($type !== 'password') value="{{ old($name) }}" @endif
        @if ($errors->has($name)) aria-invalid="true" aria-describedby="{{ $name }}-error"
        @elseif ($hint) aria-describedby="{{ $name }}-hint" @endif>
    @if ($hint)<p id="{{ $name }}-hint" class="mt-1.5 text-xs text-amerta-secondary-text">{{ $hint }}</p>@endif
    @error($name)<p id="{{ $name }}-error" role="alert" class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
</div>
