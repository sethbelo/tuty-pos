<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl">Salles & tables</flux:heading>
            <flux:text>Organisation de l'espace de vente. Les tables occupées sont en orange.</flux:text>
        </div>
        <flux:button variant="primary" icon="papi-plus" wire:click="createRoom">Nouvelle salle</flux:button>
    </div>

    @forelse ($rooms as $room)
        <flux:card wire:key="room-{{ $room->id }}">
            <div class="mb-4 flex items-center justify-between gap-2">
                <div>
                    <flux:heading size="lg">{{ $room->name }}</flux:heading>
                    <flux:text>{{ $room->tables->count() }} table(s) · {{ $room->tables->sum('seats') }} places</flux:text>
                </div>
                <div class="flex gap-1">
                    <flux:button size="sm" icon="papi-plus" wire:click="createTable({{ $room->id }})">Table</flux:button>
                    <flux:button size="sm" variant="ghost" icon="papi-pen" wire:click="editRoom({{ $room->id }})" aria-label="Renommer" />
                    <flux:button size="sm" variant="ghost" icon="papi-trash" wire:click="deleteRoom({{ $room->id }})" wire:confirm="Supprimer la salle et ses tables ?" aria-label="Supprimer" />
                </div>
            </div>
            <div class="grid grid-cols-3 gap-3 sm:grid-cols-5 lg:grid-cols-8">
                @foreach ($room->tables as $table)
                    <div wire:key="t-{{ $table->id }}" @class([
                        'group relative flex aspect-square flex-col items-center justify-center rounded-xl border-2 text-center',
                        'border-brand-500 bg-brand-50 dark:bg-brand-900/30' => $table->openOrder,
                        'border-zinc-200 dark:border-zinc-600' => ! $table->openOrder,
                        'opacity-40 border-dashed' => ! $table->is_active,
                    ])>
                        <span class="text-lg font-bold">{{ $table->name }}</span>
                        <span class="text-xs text-zinc-500">{{ $table->seats }} pl.</span>
                        @if ($table->openOrder)<span class="text-xs font-semibold text-brand-700">{{ money($table->openOrder->total) }}</span>@endif
                        <div class="absolute inset-x-1 bottom-1 hidden justify-center gap-1 group-hover:flex">
                            <flux:button size="xs" icon="papi-pen" wire:click="editTable({{ $table->id }})" aria-label="Modifier" />
                            <flux:button size="xs" icon="papi-trash" wire:click="deleteTable({{ $table->id }})" wire:confirm="Supprimer cette table ?" aria-label="Supprimer" />
                        </div>
                    </div>
                @endforeach
            </div>
        </flux:card>
    @empty
        <flux:callout icon="papi-info">Créez une première salle (ex. « Salle principale », « Terrasse ») puis ajoutez-y des tables.</flux:callout>
    @endforelse

    <flux:modal name="room" class="w-full max-w-sm">
        <form wire:submit="saveRoom" class="space-y-4">
            <flux:heading size="lg">{{ $roomId ? 'Renommer la salle' : 'Nouvelle salle' }}</flux:heading>
            <flux:input wire:model="roomName" label="Nom" required />
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Annuler</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">Enregistrer</flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal name="table" class="w-full max-w-sm">
        <form wire:submit="saveTable" class="space-y-4">
            <flux:heading size="lg">{{ $tableId ? 'Modifier la table' : 'Nouvelle table' }}</flux:heading>
            <flux:select wire:model="tableRoomId" label="Salle">
                @foreach ($rooms as $r)<flux:select.option :value="$r->id">{{ $r->name }}</flux:select.option>@endforeach
            </flux:select>
            <flux:input wire:model="tableName" label="Nom / numéro" required />
            <flux:input wire:model="seats" type="number" min="1" label="Nombre de places" />
            <flux:switch wire:model="tableActive" label="Table active" />
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Annuler</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">Enregistrer</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
