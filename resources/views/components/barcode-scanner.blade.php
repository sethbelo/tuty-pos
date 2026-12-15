@props(['action' => 'scan'])
{{--
    Lecture de codes-barres et QR codes.
    - Douchette USB / Bluetooth : elle « tape » le code très vite puis Entrée ; on capte
      cette rafale où que soit le curseur.
    - Caméra : lecture via l'API BarcodeDetector du navigateur (Chrome, Edge, Android).
    Le code lu est envoyé à la méthode Livewire indiquée par « action ».
--}}
<div
    x-data="{
        buffer: '',
        last: 0,
        open: false,
        supported: 'BarcodeDetector' in window,
        error: null,
        stream: null,
        detector: null,
        loop: null,
        send(code) {
            code = (code || '').trim();
            if (code.length < 3) return;
            $wire.{{ $action }}(code);
        },
        key(e) {
            if (e.ctrlKey || e.metaKey || e.altKey) return;
            const now = performance.now();
            const fast = now - this.last < 50;
            this.last = now;
            if (e.key === 'Enter') {
                if (this.buffer.length >= 4) {
                    e.preventDefault();
                    // Une douchette tape dans le champ actif : on retire ce qu'elle y a mis.
                    const el = document.activeElement;
                    if (el && 'value' in el && el.value.endsWith(this.buffer)) {
                        el.value = el.value.slice(0, -this.buffer.length);
                        el.dispatchEvent(new Event('input', { bubbles: true }));
                    }
                    this.send(this.buffer);
                }
                this.buffer = '';
                return;
            }
            if (e.key.length !== 1) return;
            this.buffer = fast ? this.buffer + e.key : e.key;
        },
        async start() {
            this.open = true;
            this.error = null;
            if (! this.supported) return;
            try {
                this.detector ??= new BarcodeDetector({ formats: ['qr_code', 'ean_13', 'ean_8', 'code_128', 'code_39', 'upc_a', 'upc_e', 'itf'] });
                this.stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
                this.$refs.video.srcObject = this.stream;
                await this.$refs.video.play();
                this.loop = setInterval(async () => {
                    try {
                        const codes = await this.detector.detect(this.$refs.video);
                        if (codes.length) {
                            this.send(codes[0].rawValue);
                            navigator.vibrate?.(80);
                            this.stop();
                        }
                    } catch {}
                }, 250);
            } catch (e) {
                this.error = 'Impossible d’accéder à la caméra. Autorisez-la dans le navigateur.';
            }
        },
        stop() {
            clearInterval(this.loop);
            this.stream?.getTracks().forEach(t => t.stop());
            this.stream = null;
            this.open = false;
        },
    }"
    x-on:keydown.window="key($event)"
    x-on:keydown.escape.window="open && stop()"
    {{ $attributes->class('contents') }}
>
    <flux:tooltip content="Scanner un code-barres ou un QR code" position="bottom">
        <flux:button size="sm" variant="subtle" square x-on:click="start()" aria-label="Scanner un code-barres ou un QR code avec la caméra">
            <flux:icon.qr-code class="size-5" />
        </flux:button>
    </flux:tooltip>

    <template x-teleport="body">
        <div x-show="open" x-cloak x-transition.opacity class="fixed inset-0 z-[60] flex items-center justify-center bg-black/70 p-4" role="dialog" aria-modal="true" aria-label="Scanner un code">
            <div class="w-full max-w-md space-y-4 rounded-2xl bg-white p-5 dark:bg-zinc-900" x-on:click.outside="stop()">
                <div class="flex items-center justify-between">
                    <flux:heading size="lg">Scanner un article</flux:heading>
                    <flux:button size="sm" variant="ghost" icon="papi-cross" x-on:click="stop()" aria-label="Fermer" />
                </div>
                <template x-if="supported">
                    <div class="relative overflow-hidden rounded-xl bg-black">
                        <video x-ref="video" class="aspect-[4/3] w-full object-cover" playsinline muted></video>
                        <div class="pointer-events-none absolute inset-8 rounded-xl border-2 border-white/80"></div>
                    </div>
                </template>
                <p x-show="error" x-text="error" class="text-sm text-red-600"></p>
                <flux:text size="sm" x-show="supported">Placez le code-barres ou le QR code dans le cadre.</flux:text>
                <flux:callout x-show="! supported" icon="papi-info">
                    Ce navigateur ne lit pas les codes avec la caméra. Utilisez une douchette : il suffit de scanner, l'article s'ajoute au panier.
                </flux:callout>
                <form class="flex gap-2" x-on:submit.prevent="send($refs.manual.value); $refs.manual.value = ''; stop()">
                    <input x-ref="manual" type="text" inputmode="text" placeholder="Ou saisissez le code…" aria-label="Code à saisir" class="h-10 min-w-0 flex-1 rounded-lg border border-zinc-200 bg-white px-3 text-sm dark:border-white/10 dark:bg-white/10" />
                    <flux:button type="submit" variant="primary">Ajouter</flux:button>
                </form>
            </div>
        </div>
    </template>
</div>
