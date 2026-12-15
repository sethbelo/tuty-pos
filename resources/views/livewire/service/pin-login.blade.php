<div class="flex min-h-dvh items-center justify-center p-4">
    <div class="w-full max-w-sm space-y-6 rounded-3xl bg-white p-6 shadow-xl dark:bg-zinc-900"
        x-data="{
            {{-- Saisie gardée dans le navigateur : le code part au serveur une seule fois, complet. --}}
            code: '',
            busy: false,
            press(d) {
                if (this.busy || this.code.length >= {{ \App\Models\User::PIN_LENGTH }}) return;
                this.code += d;
                if (this.code.length === {{ \App\Models\User::PIN_LENGTH }}) {
                    this.busy = true;
                    $wire.set('pin', this.code).finally(() => { this.code = ''; this.busy = false });
                }
            },
            erase() { if (! this.busy) this.code = this.code.slice(0, -1) },
        }"
        x-on:keydown.window="
            if (/^\d$/.test($event.key)) press($event.key);
            else if ($event.key === 'Backspace') erase();
        ">
        <div class="space-y-2 text-center">
            <x-app-logo-icon class="mx-auto size-12" />
            <flux:heading size="xl">{{ $establishment->name }}</flux:heading>
            <flux:text>Saisissez votre code personnel à {{ \App\Models\User::PIN_LENGTH }} chiffres.</flux:text>
        </div>

        <div class="flex justify-center gap-3" aria-live="polite" x-bind:aria-label="code.length + ' chiffre(s) saisi(s) sur {{ \App\Models\User::PIN_LENGTH }}'">
            @for ($i = 0; $i < \App\Models\User::PIN_LENGTH; $i++)
                <span class="size-4 rounded-full border-2 transition"
                    x-bind:class="code.length > {{ $i }} ? 'border-[var(--color-accent)] bg-[var(--color-accent)]' : 'border-zinc-300 dark:border-zinc-600'"></span>
            @endfor
        </div>

        @error('pin')
            <p class="text-center text-sm font-medium text-red-600" role="alert">{{ $message }}</p>
        @enderror

        <div class="grid grid-cols-3 gap-3" role="group" aria-label="Pavé numérique">
            @foreach ([1, 2, 3, 4, 5, 6, 7, 8, 9] as $digit)
                <button type="button" x-on:click="press('{{ $digit }}')" class="h-16 rounded-2xl bg-zinc-100 text-2xl font-semibold text-zinc-900 transition active:scale-95 hover:bg-zinc-200 dark:bg-zinc-800 dark:text-white dark:hover:bg-zinc-700">{{ $digit }}</button>
            @endforeach
            <span></span>
            <button type="button" x-on:click="press('0')" class="h-16 rounded-2xl bg-zinc-100 text-2xl font-semibold text-zinc-900 transition active:scale-95 hover:bg-zinc-200 dark:bg-zinc-800 dark:text-white dark:hover:bg-zinc-700">0</button>
            <button type="button" x-on:click="erase()" aria-label="Effacer le dernier chiffre" class="flex h-16 items-center justify-center rounded-2xl text-zinc-500 transition active:scale-95 hover:bg-zinc-100 dark:hover:bg-zinc-800">
                <flux:icon.backspace class="size-7" />
            </button>
        </div>

        <div wire:loading wire:target="pin,login" class="text-center text-sm text-zinc-500">Vérification…</div>
        <p class="text-center text-xs text-zinc-400">Vous n'avez pas de code ? Demandez-le à votre responsable.</p>
    </div>
</div>
