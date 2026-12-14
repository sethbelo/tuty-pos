{{-- Papicons « arrow-right-up » — https://icons.papillon.bzh (MIT, PapillonApp) --}}
@php $attributes = $unescapedForwardedAttributes ?? $attributes; @endphp

@props([
    'variant' => 'outline',
])

@php
$classes = Flux::classes('shrink-0')
    ->add(match($variant) {
        'outline' => '[:where(&)]:size-6',
        'solid' => '[:where(&)]:size-6',
        'mini' => '[:where(&)]:size-5',
        'micro' => '[:where(&)]:size-4',
        default => '[:where(&)]:size-6',
    });
@endphp

<svg {{ $attributes->class($classes) }} data-flux-icon aria-hidden="true" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
<path d="M19.5 15C19.5 15.8284 18.8284 16.5 18 16.5C17.1716 16.5 16.5 15.8284 16.5 15V9.62109L7.06056 19.0605C6.47477 19.6463 5.52525 19.6463 4.93946 19.0605C4.35368 18.4748 4.35368 17.5252 4.93946 16.9395L14.3789 7.5H9.00001C8.17158 7.5 7.50001 6.82843 7.50001 6C7.50001 5.17157 8.17158 4.5 9.00001 4.5H18C18.8284 4.5 19.5 5.17157 19.5 6V15Z" fill="currentColor"/>
</svg>
