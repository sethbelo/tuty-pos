<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl">Zones & tables</flux:heading>
            <flux:text>Personnalisez la salle zone par zone : tables, places, et personnel affecté à chaque zone.</flux:text>
        </div>
        <flux:button variant="primary" icon="papi-plus" wire:click="createRoom">Nouvelle zone</flux:button>
    </div>

    {{-- Résumé --}}
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-5">
        @foreach ([['Zones', $summary['zones'], 'papi-grid'], ['Tables actives', $summary['tables'], 'papi-chair'], ['Places', $summary['seats'], 'papi-users'], ['Tables occupées', $summary['occupied'], 'papi-cutlery'], ['Personnes affectées', $summary['staff'], 'papi-user']] as [$label, $value, $icon])
            <div class="rounded-xl border border-zinc-200 bg-white p-3 dark:border-zinc-700 dark:bg-zinc-900">
                <div class="flex items-center gap-2 text-xs text-zinc-500"><flux:icon :icon="$icon" class="size-3.5" />{{ $label }}</div>
                <div class="mt-1 text-2xl font-bold text-zinc-900 dark:text-white">{{ $value }}</div>
            </div>
        @endforeach
    </div>

    @forelse ($rooms as $room)
        @php
            $activeTables = $room->tables->where('is_active', true);
            $occupied = $activeTables->filter(fn ($t) => $t->openOrder)->count();
        @endphp
        <flux:card wire:key="room-{{ $room->id }}" class="space-y-5 border-s-4 !border-s-[var(--zone)] p-5" style="--zone: var(--color-{{ $room->color }}-500)">
            {{-- En-tête de zone --}}
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <span class="size-3 rounded-full bg-[var(--zone)]"></span>
                        <flux:heading size="lg">{{ $room->name }}</flux:heading>
                        @unless ($room->is_active)<flux:badge size="sm" color="zinc">Fermée</flux:badge>@endunless
                    </div>
                    @if ($room->description)<flux:text class="mt-1">{{ $room->description }}</flux:text>@endif
                    <flux:text size="sm" class="mt-1">
                        {{ $activeTables->count() }} table(s) · {{ $activeTables->sum('seats') }} places · {{ $occupied }} occupée(s)
                    </flux:text>
                </div>
                <div class="flex flex-wrap gap-1">
                    <flux:button size="sm" icon="papi-plus" wire:click="createTable({{ $room->id }})">Table</flux:button>
                    <flux:button size="sm" icon="papi-grid" wire:click="openBulk({{ $room->id }})">Plusieurs tables</flux:button>
                    <flux:button size="sm" icon="papi-user" wire:click="createAssignment({{ $room->id }})">Affecter</flux:button>
                    <flux:dropdown align="end">
                        <flux:button size="sm" variant="ghost" icon="ellipsis-vertical" aria-label="Plus d'actions sur la zone" />
                        <flux:menu>
                            <flux:menu.item icon="papi-pen" wire:click="editRoom({{ $room->id }})">Modifier la zone</flux:menu.item>
                            @unless ($loop->first)<flux:menu.item icon="chevron-up" wire:click="moveRoom({{ $room->id }}, -1)">Monter</flux:menu.item>@endunless
                            @unless ($loop->last)<flux:menu.item icon="chevron-down" wire:click="moveRoom({{ $room->id }}, 1)">Descendre</flux:menu.item>@endunless
                            <flux:menu.separator />
                            <flux:menu.item icon="papi-trash" variant="danger" wire:click="deleteRoom({{ $room->id }})" wire:confirm="Supprimer la zone, ses tables et ses affectations ?">Supprimer</flux:menu.item>
                        </flux:menu>
                    </flux:dropdown>
                </div>
            </div>

            <div class="grid gap-5 xl:grid-cols-[minmax(0,1fr)_18rem]">
                {{-- Plan des tables --}}
                <div>
                    @if ($room->tables->isEmpty())
                        <div class="rounded-xl border-2 border-dashed border-zinc-200 p-6 text-center text-sm text-zinc-500 dark:border-zinc-700">
                            Aucune table. Ajoutez-en une, ou générez-en plusieurs d'un coup.
                        </div>
                    @else
                        <div class="grid grid-cols-4 gap-3 sm:grid-cols-6 lg:grid-cols-8">
                            @foreach ($room->tables as $table)
                                <div wire:key="t-{{ $table->id }}" @class([
                                    'group relative flex flex-col items-center justify-center border-2 p-1 text-center',
                                    $table->shape->classes(),
                                    'border-[var(--zone)] bg-[color-mix(in_oklab,var(--zone)_14%,transparent)]' => $table->openOrder,
                                    'border-zinc-200 bg-white dark:border-zinc-600 dark:bg-zinc-800' => ! $table->openOrder,
                                    'opacity-40 border-dashed' => ! $table->is_active,
                                ])>
                                    <span class="text-base font-bold leading-tight">{{ $table->name }}</span>
                                    <span class="flex items-center gap-0.5 text-[11px] text-zinc-500"><flux:icon.papi-users class="size-3" />{{ $table->seats }}</span>
                                    @if ($table->openOrder)<span class="text-[11px] font-semibold">{{ money($table->openOrder->total) }}</span>@endif
                                    <div class="absolute inset-0 hidden items-center justify-center gap-1 rounded-[inherit] bg-white/85 group-hover:flex group-focus-within:flex dark:bg-zinc-900/85">
                                        <flux:button size="xs" icon="papi-pen" wire:click="editTable({{ $table->id }})" aria-label="Modifier {{ $table->name }}" />
                                        <flux:button size="xs" icon="papi-trash" wire:click="deleteTable({{ $table->id }})" wire:confirm="Supprimer cette table ?" aria-label="Supprimer {{ $table->name }}" />
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                {{-- Personnel affecté --}}
                <div class="rounded-xl bg-zinc-50 p-3 dark:bg-zinc-800/60">
                    <div class="mb-2 flex items-center justify-between">
                        <span class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Personnel de la zone</span>
                        <flux:button size="xs" variant="ghost" icon="papi-plus" wire:click="createAssignment({{ $room->id }})" aria-label="Affecter quelqu'un à {{ $room->name }}" />
                    </div>
                    @forelse ($room->assignments as $a)
                        <div wire:key="a-{{ $a->id }}" @class(['flex items-center gap-2 rounded-lg px-1 py-1.5', 'opacity-50' => ! $a->is_active])>
                            <flux:avatar size="xs" circle :src="$a->user?->avatarUrl()" :name="$a->displayName()" />
                            <div class="min-w-0 flex-1">
                                <div class="truncate text-sm font-medium">{{ $a->displayName() }}</div>
                                <div class="truncate text-xs text-zinc-500">
                                    {{ $a->kind->label() }}{{ $a->company ? ' · '.$a->company : '' }}{{ $a->shift ? ' · '.$a->shift : '' }}{{ $a->is_active ? '' : ' · en pause' }}
                                </div>
                            </div>
                            <flux:dropdown align="end">
                                <flux:button size="xs" variant="ghost" icon="ellipsis-vertical" aria-label="Actions pour {{ $a->displayName() }}" />
                                <flux:menu>
                                    <flux:menu.item icon="papi-pen" wire:click="editAssignment({{ $a->id }})">Modifier</flux:menu.item>
                                    <flux:menu.item :icon="$a->is_active ? 'papi-clock' : 'papi-check'" wire:click="toggleAssignment({{ $a->id }})">{{ $a->is_active ? 'Mettre en pause' : 'Réactiver' }}</flux:menu.item>
                                    <flux:menu.item icon="papi-trash" variant="danger" wire:click="deleteAssignment({{ $a->id }})">Retirer de la zone</flux:menu.item>
                                </flux:menu>
                            </flux:dropdown>
                        </div>
                    @empty
                        <p class="py-2 text-sm text-zinc-500">Personne n'est affecté à cette zone.</p>
                    @endforelse
                </div>
            </div>
        </flux:card>
    @empty
        <flux:callout icon="papi-info">Créez une première zone (ex. « Salle principale », « Terrasse », « VIP ») puis ajoutez-y des tables.</flux:callout>
    @endforelse

    {{-- Zone --}}
    <flux:modal name="room" class="w-full max-w-md">
        <form wire:submit="saveRoom" class="space-y-4">
            <flux:heading size="lg">{{ $roomId ? 'Modifier la zone' : 'Nouvelle zone' }}</flux:heading>
            <flux:input wire:model="roomName" label="Nom" placeholder="Terrasse, Salle VIP, Bar…" required />
            <flux:input wire:model="roomDescription" label="Description" placeholder="Facultatif" />
            <div>
                <flux:label>Couleur</flux:label>
                <div class="mt-2 flex flex-wrap gap-2" role="radiogroup" aria-label="Couleur de la zone">
                    @foreach (\App\Models\Room::COLORS as $key => $label)
                        <button type="button" role="radio" aria-checked="{{ $roomColor === $key ? 'true' : 'false' }}" aria-label="{{ $label }}" title="{{ $label }}"
                            wire:click="$set('roomColor', '{{ $key }}')"
                            style="background-color: var(--color-{{ $key }}-500)"
                            @class(['size-7 rounded-full', 'ring-2 ring-offset-2 ring-zinc-900 dark:ring-white dark:ring-offset-zinc-800' => $roomColor === $key])></button>
                    @endforeach
                </div>
            </div>
            <flux:switch wire:model="roomActive" label="Zone ouverte" description="Une zone fermée n'apparaît plus en caisse." />
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Annuler</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">Enregistrer</flux:button>
            </div>
        </form>
    </flux:modal>

    {{-- Table --}}
    <flux:modal name="table" class="w-full max-w-md">
        <form wire:submit="saveTable" class="space-y-4">
            <flux:heading size="lg">{{ $tableId ? 'Modifier la table' : 'Nouvelle table' }}</flux:heading>
            <flux:select wire:model="tableRoomId" label="Zone">
                @foreach ($rooms as $r)<flux:select.option :value="$r->id">{{ $r->name }}</flux:select.option>@endforeach
            </flux:select>
            <div class="grid grid-cols-2 gap-3">
                <flux:input wire:model="tableName" label="Nom / numéro" required />
                <flux:input wire:model="seats" type="number" min="1" max="100" label="Nombre de places" />
            </div>
            <flux:radio.group wire:model="shape" label="Forme" variant="segmented">
                @foreach ($shapes as $s)<flux:radio :value="$s->value" :label="$s->label()" />@endforeach
            </flux:radio.group>
            <flux:switch wire:model="tableActive" label="Table active" />
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Annuler</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">Enregistrer</flux:button>
            </div>
        </form>
    </flux:modal>

    {{-- Plusieurs tables --}}
    <flux:modal name="bulk" class="w-full max-w-md">
        <form wire:submit="generateTables" class="space-y-4">
            <div>
                <flux:heading size="lg">Ajouter plusieurs tables</flux:heading>
                <flux:text>Crée d'un coup des tables identiques, numérotées à la suite.</flux:text>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <flux:input wire:model.live="bulkCount" type="number" min="1" max="50" label="Nombre de tables" />
                <flux:input wire:model.live="bulkSeats" type="number" min="1" max="100" label="Places par table" />
                <flux:input wire:model.live="bulkPrefix" label="Préfixe" placeholder="T" />
                <flux:input wire:model.live="bulkStart" type="number" min="0" label="Premier numéro" />
            </div>
            <flux:radio.group wire:model="bulkShape" label="Forme" variant="segmented">
                @foreach ($shapes as $s)<flux:radio :value="$s->value" :label="$s->label()" />@endforeach
            </flux:radio.group>
            @if (is_numeric($bulkCount) && is_numeric($bulkSeats) && is_numeric($bulkStart) && $bulkCount > 0)
                <flux:callout icon="papi-info">
                    {{ $bulkCount }} table(s) de {{ trim($bulkPrefix) }}{{ $bulkStart }} à {{ trim($bulkPrefix) }}{{ $bulkStart + $bulkCount - 1 }}, soit {{ $bulkCount * $bulkSeats }} places.
                </flux:callout>
            @endif
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Annuler</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">Créer les tables</flux:button>
            </div>
        </form>
    </flux:modal>

    {{-- Affectation --}}
    <flux:modal name="assignment" class="w-full max-w-md">
        <form wire:submit="saveAssignment" class="space-y-4">
            <div>
                <flux:heading size="lg">{{ $assignmentId ? 'Modifier l\'affectation' : 'Affecter à une zone' }}</flux:heading>
                <flux:text>Serveur, serveuse ou prestataire chargé de la zone.</flux:text>
            </div>
            <flux:select wire:model="assignRoomId" label="Zone">
                @foreach ($rooms as $r)<flux:select.option :value="$r->id">{{ $r->name }}</flux:select.option>@endforeach
            </flux:select>
            <flux:radio.group wire:model.live="assignKind" label="Rôle dans la zone" variant="segmented">
                @foreach ($kinds as $k)<flux:radio :value="$k->value" :label="$k->label()" />@endforeach
            </flux:radio.group>
            <flux:radio.group wire:model.live="assignSource" label="Personne" variant="segmented">
                <flux:radio value="staff" label="Membre du personnel" />
                <flux:radio value="external" label="Sans compte" />
            </flux:radio.group>
            @if ($assignSource === 'staff')
                <flux:select wire:model="assignUserId" label="Membre du personnel" placeholder="Choisir…">
                    @foreach ($staff as $u)<flux:select.option :value="$u->id">{{ $u->name }}{{ $u->job_title ? ' — '.$u->job_title : '' }}</flux:select.option>@endforeach
                </flux:select>
            @else
                <flux:input wire:model="assignName" label="Nom" required />
                <flux:input wire:model="assignPhone" label="Téléphone" type="tel" />
            @endif
            @if ($assignKind === 'contractor')
                <flux:input wire:model="assignCompany" label="Société / agence" placeholder="Facultatif" />
            @endif
            <flux:input wire:model="assignShift" label="Service" placeholder="Midi, Soir, Week-end… (facultatif)" />
            <flux:input wire:model="assignNote" label="Note" placeholder="Facultatif" />
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Annuler</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">Enregistrer</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
