<?php

namespace App\Livewire\Manager;

use App\Enums\OrderStatus;
use App\Models\DiningTable;
use App\Models\Room;
use Flux\Flux;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Salles & tables')]
class Floor extends Component
{
    public ?int $roomId = null;
    public string $roomName = '';

    public ?int $tableId = null;
    public ?string $tableRoomId = null;
    public string $tableName = '';
    public int $seats = 4;
    public bool $tableActive = true;

    public function createRoom(): void
    {
        $this->reset('roomId', 'roomName');
        Flux::modal('room')->show();
    }

    public function editRoom(int $id): void
    {
        $room = Room::findOrFail($id);
        $this->roomId = $room->id;
        $this->roomName = $room->name;
        Flux::modal('room')->show();
    }

    public function saveRoom(): void
    {
        $this->validate(['roomName' => ['required', 'string', 'max:100']], [], ['roomName' => 'nom de la salle']);
        $this->roomId
            ? Room::findOrFail($this->roomId)->update(['name' => $this->roomName])
            : Room::create(['name' => $this->roomName, 'position' => (int) Room::max('position') + 1]);
        Flux::modal('room')->close();
        Flux::toast('Salle enregistrée.', variant: 'success');
    }

    public function deleteRoom(int $id): void
    {
        $room = Room::findOrFail($id);
        if ($room->tables()->whereHas('orders', fn ($q) => $q->where('status', OrderStatus::Open))->exists()) {
            Flux::toast('Des commandes sont en cours dans cette salle.', variant: 'danger');

            return;
        }
        $room->delete();
        Flux::toast('Salle supprimée.');
    }

    public function createTable(int $roomId): void
    {
        $this->reset('tableId', 'tableName', 'seats', 'tableActive');
        $this->tableRoomId = (string) Room::findOrFail($roomId)->id;
        Flux::modal('table')->show();
    }

    public function editTable(int $id): void
    {
        $t = DiningTable::findOrFail($id);
        $this->fill(['tableId' => $t->id, 'tableRoomId' => (string) $t->room_id, 'tableName' => $t->name, 'seats' => $t->seats, 'tableActive' => $t->is_active]);
        Flux::modal('table')->show();
    }

    public function saveTable(): void
    {
        $this->validate([
            'tableRoomId' => ['required', Rule::exists('rooms', 'id')->where('establishment_id', auth()->user()->establishment_id)],
            'tableName' => ['required', 'string', 'max:50'],
            'seats' => ['required', 'integer', 'min:1', 'max:100'],
        ], [], ['tableName' => 'nom de la table', 'seats' => 'places', 'tableRoomId' => 'salle']);

        $data = ['room_id' => (int) $this->tableRoomId, 'name' => $this->tableName, 'seats' => $this->seats, 'is_active' => $this->tableActive];
        $this->tableId ? DiningTable::findOrFail($this->tableId)->update($data) : DiningTable::create($data);
        Flux::modal('table')->close();
        Flux::toast('Table enregistrée.', variant: 'success');
    }

    public function deleteTable(int $id): void
    {
        $table = DiningTable::findOrFail($id);
        if ($table->openOrder()->exists()) {
            Flux::toast('Cette table a une commande en cours.', variant: 'danger');

            return;
        }
        $table->delete();
        Flux::toast('Table supprimée.');
    }

    public function render()
    {
        return view('livewire.manager.floor', [
            'rooms' => Room::with(['tables.openOrder'])->orderBy('position')->orderBy('name')->get(),
        ]);
    }
}
