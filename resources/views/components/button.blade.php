@props(['variant' => 'primary', 'href' => null])

@php
    $class = $variant === 'secondary' ? 'outline-button' : 'primary-button';
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($class) }}>{{ $slot }}</a>
@else
    <button {{ $attributes->merge(['type' => 'button'])->class($class) }}>{{ $slot }}</button>
@endif
