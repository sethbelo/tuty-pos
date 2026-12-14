@props(['config', 'height' => 'h-72'])
@php $key = 'chart-'.md5(json_encode($config)); @endphp
<div wire:key="{{ $key }}" wire:ignore {{ $attributes->class(['relative', $height]) }}
    x-data="{
        chart: null,
        init() {
            const cfg = {{ Js::from($config) }};
            cfg.options = Object.assign({ responsive: true, maintainAspectRatio: false, plugins: {} }, cfg.options || {});
            const dark = document.documentElement.classList.contains('dark');
            const draw = () => {
                if (! window.Chart) return setTimeout(draw, 50);
                window.Chart.defaults.color = dark ? '#a1a1aa' : '#52525b';
                window.Chart.defaults.borderColor = dark ? '#3f3f46' : '#e4e4e7';
                window.Chart.defaults.font.family = 'Inter, ui-sans-serif, system-ui, sans-serif';
                this.chart = new window.Chart(this.$refs.canvas, cfg);
            };
            draw();
        },
        destroy() { this.chart?.destroy(); },
    }">
    <canvas x-ref="canvas"></canvas>
</div>
