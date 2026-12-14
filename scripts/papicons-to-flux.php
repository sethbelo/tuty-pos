<?php
// Convertit les SVG Papicons en icônes Blade compatibles Flux (préfixe "papi-").
[$_, $src, $dst] = $argv;
foreach (glob("$src/*.svg") as $file) {
    $name = basename($file, '.svg');
    $svg = file_get_contents($file);
    $inner = preg_replace('/^.*?<svg[^>]*>/s', '', $svg);
    $inner = preg_replace('/<\/svg>\s*$/s', '', $inner);
    $inner = str_replace(['fill="black"', 'fill="#000"'], 'fill="currentColor"', trim($inner));
    $blade = <<<BLADE
{{-- Papicons « {$name} » — https://icons.papillon.bzh (MIT, PapillonApp) --}}
@php \$attributes = \$unescapedForwardedAttributes ?? \$attributes; @endphp

@props([
    'variant' => 'outline',
])

@php
\$classes = Flux::classes('shrink-0')
    ->add(match(\$variant) {
        'outline' => '[:where(&)]:size-6',
        'solid' => '[:where(&)]:size-6',
        'mini' => '[:where(&)]:size-5',
        'micro' => '[:where(&)]:size-4',
        default => '[:where(&)]:size-6',
    });
@endphp

<svg {{ \$attributes->class(\$classes) }} data-flux-icon aria-hidden="true" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
{$inner}
</svg>

BLADE;
    file_put_contents("$dst/papi-$name.blade.php", $blade);
}
echo count(glob("$dst/*.blade.php"))." icônes\n";
