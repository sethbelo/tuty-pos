@props(['config', 'height' => 'h-72'])
@php $key = 'chart-'.md5(json_encode($config)); @endphp
{{-- Graphique Chart.js. Les couleurs nommées suivent la couleur d'accent et le thème, et se mettent à jour à chaud. --}}
<div wire:key="{{ $key }}" wire:ignore {{ $attributes->class(['relative', $height]) }}
    x-data="{
        chart: null,
        observer: null,
        init() {
            this.draw();
            // Redessine quand la couleur d'accent ou le thème clair/sombre change.
            this.observer = new MutationObserver(() => this.draw());
            this.observer.observe(document.documentElement, { attributes: true, attributeFilter: ['class', 'data-accent'] });
        },
        draw() {
            if (! window.Chart || ! window.TutyCharts) return setTimeout(() => this.draw(), 50);
            const { dark, tokens } = window.TutyCharts.chartTheme();
            const cfg = window.TutyCharts.resolveChartColors({{ Js::from($config) }}, tokens);
            cfg.options = Object.assign({ responsive: true, maintainAspectRatio: false, plugins: {} }, cfg.options || {});
            window.Chart.defaults.color = dark ? '#a1a1aa' : '#52525b';
            window.Chart.defaults.borderColor = dark ? '#3f3f46' : '#e4e4e7';
            window.Chart.defaults.font.family = 'Inter, ui-sans-serif, system-ui, sans-serif';
            this.chart?.destroy();
            this.chart = new window.Chart(this.$refs.canvas, cfg);
        },
        destroy() { this.observer?.disconnect(); this.chart?.destroy(); },
    }">
    <canvas x-ref="canvas"></canvas>
</div>
