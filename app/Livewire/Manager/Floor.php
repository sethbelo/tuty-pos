<?php

namespace App\Livewire\Manager;

use App\Enums\AssignmentKind;
use App\Enums\OrderStatus;
use App\Enums\TableShape;
use App\Models\DiningTable;
use App\Models\Room;
use App\Models\User;
use App\Models\ZoneAssignment;
use Flux\Flux;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Personnalisation de la salle, zone par zone : zones, tables (places, forme),
 * génération de tables en série et affectation du personnel ou de prestataires.
 */
#[Layout('layouts.app')]
#[Title('Zones & tables')]
class Floor extends Component
{
    // Zone
    public ?int $roomId = null;

    public string $roomName = '';

    public string $roomDescription = '';

    public string $roomColor = 'zinc';

    public bool $roomActive = true;

    // Table
    public ?int $tableId = null;

    public ?string $tableRoomId = null;

    public string $tableName = '';

    public int $seats = 4;

    public string $shape = 'square';

    public bool $tableActive = true;

    // Génération en série
    public ?int $bulkRoomId = null;

    public int $bulkCount = 4;

    public int $bulkSeats = 4;

    public string $bulkShape = 'square';

    public string $bulkPrefix = 'T';

    public int $bulkStart = 1;

    // Affectation
    public ?int $assignmentId = null;

    public ?int $assignRoomId = null;

    public string $assignKind = 'waiter';

    public string $assignSource = 'staff';

    public string $assignUserId = '';

    public string $assignName = '';

    public string $assignCompany = '';

    public string $assignPhone = '';

    public string $assignShift = '';

    public string $assignNote = '';

    public function mount(): void
    {
        $this->authorize('floor.manage');
    }

    /* ---------- Zones ---------- */

    public function createRoom(): void
    {
        $this->reset('roomId', 'roomName', 'roomDescription', 'roomColor', 'roomActive');
        $this->resetValidation();
        Flux::modal('room')->show();
    }

    public function editRoom(int $id): void
    {
        $room = Room::findOrFail($id);
        $this->fill([
            'roomId' => $room->id, 'roomName' => $room->name, 'roomDescription' => (string) $room->description,
            'roomColor' => $room->color, 'roomActive' => $room->is_active,
        ]);
        $this->resetValidation();
        Flux::modal('room')->show();
    }

    public function saveRoom(): void
    {
        $this->authorize('floor.manage');
        $this->validate([
            'roomName' => ['required', 'string', 'max:100'],
            'roomDescription' => ['nullable', 'string', 'max:255'],
            'roomColor' => ['required', Rule::in(array_keys(Room::COLORS))],
        ], [], ['roomName' => 'nom de la zone', 'roomDescription' => 'description', 'roomColor' => 'couleur']);

        $data = ['name' => $this->roomName, 'description' => $this->roomDescription ?: null, 'color' => $this->roomColor, 'is_active' => $this->roomActive];
        $this->roomId
            ? Room::findOrFail($this->roomId)->update($data)
            : Room::create($data + ['position' => (int) Room::max('position') + 1]);

        Flux::modal('room')->close();
        Flux::toast('Zone enregistrée.', variant: 'success');
    }

    public function moveRoom(int $id, int $direction): void
    {
        $this->authorize('floor.manage');
        $rooms = Room::orderBy('position')->orderBy('id')->get()->values();
        $index = $rooms->search(fn ($r) => $r->id === $id);
        $target = $index + ($direction < 0 ? -1 : 1);
        if ($index === false || ! isset($rooms[$target])) {
            return;
        }
        $ordered = $rooms->all();
        [$ordered[$index], $ordered[$target]] = [$ordered[$target], $ordered[$index]];
        DB::transaction(fn () => collect($ordered)->each(fn ($r, $i) => $r->update(['position' => $i + 1])));
    }

    public function deleteRoom(int $id): void
    {
        $this->authorize('floor.manage');
        $room = Room::findOrFail($id);
        if ($room->tables()->whereHas('orders', fn ($q) => $q->where('status', OrderStatus::Open))->exists()) {
            Flux::toast('Des commandes sont en cours dans cette zone.', variant: 'danger');

            return;
        }
        $room->delete();
        Flux::toast('Zone supprimée.');
    }

    /* ---------- Tables ---------- */

    public function createTable(int $roomId): void
    {
        $this->reset('tableId', 'tableName', 'seats', 'shape', 'tableActive');
        $room = Room::findOrFail($roomId);
        $this->tableRoomId = (string) $room->id;
        $this->tableName = 'T'.($room->tables()->count() + 1);
        $this->resetValidation();
        Flux::modal('table')->show();
    }

    public function editTable(int $id): void
    {
        $t = DiningTable::findOrFail($id);
        $this->fill([
            'tableId' => $t->id, 'tableRoomId' => (string) $t->room_id, 'tableName' => $t->name,
            'seats' => $t->seats, 'shape' => $t->shape->value, 'tableActive' => $t->is_active,
        ]);
        $this->resetValidation();
        Flux::modal('table')->show();
    }

    public function saveTable(): void
    {
        $this->authorize('floor.manage');
        $this->validate([
            'tableRoomId' => ['required', Rule::exists('rooms', 'id')->where('establishment_id', auth()->user()->establishment_id)],
            'tableName' => ['required', 'string', 'max:50'],
            'seats' => ['required', 'integer', 'min:1', 'max:100'],
            'shape' => ['required', Rule::enum(TableShape::class)],
        ], [], ['tableName' => 'nom de la table', 'seats' => 'places', 'tableRoomId' => 'zone', 'shape' => 'forme']);

        $data = ['room_id' => (int) $this->tableRoomId, 'name' => $this->tableName, 'seats' => $this->seats, 'shape' => $this->shape, 'is_active' => $this->tableActive];
        if ($this->tableId) {
            DiningTable::findOrFail($this->tableId)->update($data);
        } else {
            DiningTable::create($data + ['position' => (int) DiningTable::where('room_id', $this->tableRoomId)->max('position') + 1]);
        }
        Flux::modal('table')->close();
        Flux::toast('Table enregistrée.', variant: 'success');
    }

    public function deleteTable(int $id): void
    {
        $this->authorize('floor.manage');
        $table = DiningTable::findOrFail($id);
        if ($table->openOrder()->exists()) {
            Flux::toast('Cette table a une commande en cours.', variant: 'danger');

            return;
        }
        $table->delete();
        Flux::toast('Table supprimée.');
    }

    /** Ouvre la génération de plusieurs tables identiques dans une zone. */
    public function openBulk(int $roomId): void
    {
        $room = Room::findOrFail($roomId);
        $this->reset('bulkCount', 'bulkSeats', 'bulkShape', 'bulkPrefix');
        $this->bulkRoomId = $room->id;
        $this->bulkStart = $room->tables()->count() + 1;
        $this->resetValidation();
        Flux::modal('bulk')->show();
    }

    public function generateTables(): void
    {
        $this->authorize('floor.manage');
        $this->validate([
            'bulkRoomId' => ['required', Rule::exists('rooms', 'id')->where('establishment_id', auth()->user()->establishment_id)],
            'bulkCount' => ['required', 'integer', 'min:1', 'max:50'],
            'bulkSeats' => ['required', 'integer', 'min:1', 'max:100'],
            'bulkShape' => ['required', Rule::enum(TableShape::class)],
            'bulkPrefix' => ['nullable', 'string', 'max:20'],
            'bulkStart' => ['required', 'integer', 'min:0', 'max:9999'],
        ], [], ['bulkCount' => 'nombre de tables', 'bulkSeats' => 'places par table', 'bulkPrefix' => 'préfixe', 'bulkStart' => 'premier numéro']);

        DB::transaction(function () {
            $position = (int) DiningTable::where('room_id', $this->bulkRoomId)->max('position');
            for ($i = 0; $i < $this->bulkCount; $i++) {
                DiningTable::create([
                    'room_id' => $this->bulkRoomId,
                    'name' => trim($this->bulkPrefix).($this->bulkStart + $i),
                    'seats' => $this->bulkSeats,
                    'shape' => $this->bulkShape,
                    'position' => ++$position,
                ]);
            }
        });

        Flux::modal('bulk')->close();
        Flux::toast($this->bulkCount.' table(s) ajoutée(s), '.($this->bulkCount * $this->bulkSeats).' places.', variant: 'success');
    }

    /* ---------- Affectations ---------- */

    public function createAssignment(int $roomId): void
    {
        $this->reset('assignmentId', 'assignKind', 'assignSource', 'assignUserId', 'assignName', 'assignCompany', 'assignPhone', 'assignShift', 'assignNote');
        $this->assignRoomId = Room::findOrFail($roomId)->id;
        $this->resetValidation();
        Flux::modal('assignment')->show();
    }

    public function editAssignment(int $id): void
    {
        $a = ZoneAssignment::findOrFail($id);
        $this->fill([
            'assignmentId' => $a->id, 'assignRoomId' => $a->room_id, 'assignKind' => $a->kind->value,
            'assignSource' => $a->user_id ? 'staff' : 'external', 'assignUserId' => $a->user_id ? (string) $a->user_id : '',
            'assignName' => (string) $a->name, 'assignCompany' => (string) $a->company, 'assignPhone' => (string) $a->phone,
            'assignShift' => (string) $a->shift, 'assignNote' => (string) $a->note,
        ]);
        $this->resetValidation();
        Flux::modal('assignment')->show();
    }

    public function saveAssignment(): void
    {
        $this->authorize('floor.manage');
        $establishmentId = auth()->user()->establishment_id;
        $this->validate([
            'assignRoomId' => ['required', Rule::exists('rooms', 'id')->where('establishment_id', $establishmentId)],
            'assignKind' => ['required', Rule::enum(AssignmentKind::class)],
            'assignSource' => ['required', 'in:staff,external'],
            'assignUserId' => ['nullable', 'required_if:assignSource,staff', Rule::exists('users', 'id')->where('establishment_id', $establishmentId)->where('is_active', true)],
            'assignName' => ['nullable', 'required_if:assignSource,external', 'string', 'max:100'],
            'assignCompany' => ['nullable', 'string', 'max:100'],
            'assignPhone' => ['nullable', 'string', 'max:30'],
            'assignShift' => ['nullable', 'string', 'max:50'],
            'assignNote' => ['nullable', 'string', 'max:255'],
        ], [
            'assignUserId.required_if' => 'Choisissez un membre du personnel.',
            'assignName.required_if' => 'Indiquez le nom de la personne.',
        ], ['assignUserId' => 'membre du personnel', 'assignName' => 'nom', 'assignCompany' => 'société', 'assignPhone' => 'téléphone', 'assignShift' => 'service']);

        $staff = $this->assignSource === 'staff';
        $data = [
            'room_id' => $this->assignRoomId,
            'kind' => $this->assignKind,
            'user_id' => $staff ? (int) $this->assignUserId : null,
            'name' => $staff ? null : $this->assignName,
            'company' => $this->assignCompany ?: null,
            'phone' => $staff ? null : ($this->assignPhone ?: null),
            'shift' => $this->assignShift ?: null,
            'note' => $this->assignNote ?: null,
        ];

        if ($staff && ZoneAssignment::where('room_id', $this->assignRoomId)->where('user_id', $data['user_id'])
            ->when($this->assignmentId, fn ($q) => $q->whereKeyNot($this->assignmentId))->exists()) {
            $this->addError('assignUserId', 'Cette personne est déjà affectée à cette zone.');

            return;
        }

        $this->assignmentId
            ? ZoneAssignment::findOrFail($this->assignmentId)->update($data)
            : ZoneAssignment::create($data);

        Flux::modal('assignment')->close();
        Flux::toast('Affectation enregistrée.', variant: 'success');
    }

    public function toggleAssignment(int $id): void
    {
        $this->authorize('floor.manage');
        $a = ZoneAssignment::findOrFail($id);
        $a->update(['is_active' => ! $a->is_active]);
    }

    public function deleteAssignment(int $id): void
    {
        $this->authorize('floor.manage');
        ZoneAssignment::findOrFail($id)->delete();
        Flux::toast('Affectation retirée.');
    }

    public function render()
    {
        $rooms = Room::with(['tables.openOrder', 'assignments.user'])->orderBy('position')->orderBy('id')->get();
        $tables = $rooms->flatMap->tables->where('is_active', true);

        return view('livewire.manager.floor', [
            'rooms' => $rooms,
            'summary' => [
                'zones' => $rooms->count(),
                'tables' => $tables->count(),
                'seats' => $tables->sum('seats'),
                'occupied' => $tables->filter(fn ($t) => $t->openOrder)->count(),
                'staff' => $rooms->flatMap->assignments->where('is_active', true)->count(),
            ],
            'staff' => User::where('establishment_id', auth()->user()->establishment_id)->where('is_active', true)->orderBy('name')->get(),
            'shapes' => TableShape::cases(),
            'kinds' => AssignmentKind::cases(),
        ]);
    }
}
