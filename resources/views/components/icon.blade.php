@props(['name'])

{{-- Each symbol is defined once in icons.blade.php. Give the link or button a text label. --}}
<svg aria-hidden="true" {{ $attributes->merge(['class' => 'shrink-0']) }}>
    <use href="#icon-{{ $name }}"></use>
</svg>
