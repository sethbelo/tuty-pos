@php use App\Enums\Role; $isAdmin = auth()->user()->isAdmin(); @endphp
<div class="space-y-10">
    <livewire:manager.staff embedded />

    <form wire:submit="savePermissions" class="space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div class="flex items-start gap-3">
                <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-zinc-100 text-[var(--color-accent-content)] dark:bg-zinc-800">
                    <flux:icon.papi-lock class="size-5" />
                </span>
                <div>
                    <flux:heading size="lg">Permissions par rôle</flux:heading>
                    <flux:text size="sm" class="mt-1 max-w-2xl">
                        Droits accordés par défaut à chaque rôle. Un compte peut recevoir des permissions personnalisées depuis sa fiche.
                        L'administrateur dispose toujours de tous les droits.
                    </flux:text>
                </div>
            </div>
            @unless ($isAdmin)
                <flux:badge icon="papi-eye" color="zinc">Lecture seule</flux:badge>
            @endunless
        </div>

        <div class="overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-700">
            <table class="w-full min-w-[36rem] text-sm">
                <thead class="bg-zinc-50 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300">
                    <tr>
                        <th scope="col" class="px-4 py-3 text-start font-medium">Permission</th>
                        @foreach ($roles as $role)
                            <th scope="col" class="w-32 px-4 py-3 text-center font-medium"><flux:badge size="sm" :color="$role->color()">{{ $role->label() }}</flux:badge></th>
                        @endforeach
                    </tr>
                </thead>
                @foreach ($permissions as $group => $items)
                    <tbody class="divide-y divide-zinc-100 dark:divide-zinc-700">
                        <tr class="bg-white dark:bg-zinc-900">
                            <th colspan="{{ count($roles) + 1 }}" scope="colgroup" class="px-4 pt-4 pb-1 text-start text-xs font-semibold uppercase tracking-wide text-zinc-400">{{ $group }}</th>
                        </tr>
                        @foreach ($items as $permission)
                            <tr wire:key="perm-{{ $permission->value }}" class="bg-white dark:bg-zinc-900">
                                <td class="px-4 py-2.5 text-zinc-700 dark:text-zinc-200">{{ $permission->label() }}</td>
                                @foreach ($roles as $role)
                                    <td class="px-4 py-2.5 text-center">
                                        @if ($role === Role::Admin)
                                            <flux:icon.papi-check class="mx-auto size-5 text-[var(--color-accent-content)]" aria-label="Toujours accordée" />
                                        @elseif (! $role->atLeast($permission->minRole()))
                                            <span class="text-zinc-300 dark:text-zinc-600" title="Réservée à un rôle supérieur">—</span>
                                        @else
                                            <div class="flex justify-center">
                                                <flux:checkbox wire:model="matrix.{{ $role->value }}" :value="$permission->value" :disabled="! $isAdmin" aria-label="{{ $permission->label() }} — {{ $role->label() }}" />
                                            </div>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                @endforeach
            </table>
        </div>

        @if ($isAdmin)
            <x-settings.actions label="Enregistrer les permissions">
                <flux:button variant="ghost" icon="papi-arrow-left" wire:click="resetPermissions" wire:confirm="Rétablir les permissions par défaut des rôles ?">Valeurs par défaut</flux:button>
            </x-settings.actions>
        @endif
    </form>
</div>
