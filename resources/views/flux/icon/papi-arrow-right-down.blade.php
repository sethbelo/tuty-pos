{{-- Papicons « arrow-right-down » — https://icons.papillon.bzh (MIT, PapillonApp) --}}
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
<path d="M19.5 8.99989C19.5 8.17146 18.8284 7.49989 18 7.49989C17.1716 7.49989 16.5 8.17146 16.5 8.99989V14.3788L7.06056 4.93934C6.47477 4.35355 5.52525 4.35355 4.93946 4.93934C4.35368 5.52513 4.35368 6.47465 4.93946 7.06043L14.3789 16.4999H9.00001C8.17158 16.4999 7.50001 17.1715 7.50001 17.9999C7.50001 18.8283 8.17158 19.4999 9.00001 19.4999H18C18.8284 19.4999 19.5 18.8283 19.5 17.9999V8.99989Z" fill="currentColor"/>
</svg>
