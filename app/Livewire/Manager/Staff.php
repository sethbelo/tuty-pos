<?php

namespace App\Livewire\Manager;

use App\Enums\Role;
use App\Models\Order;
use App\Models\User;
use Flux\Flux;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Gestion du personnel.
 * - L'administrateur gère tous les comptes de l'établissement.
 * - Le gérant ne gère que les caissiers et caissières.
 */
#[Layout('layouts.app')]
#[Title('Personnel')]
class Staff extends Component
{
    public ?int $editingId = null;
    public string $name = '';
    public string $email = '';
    public ?string $phone = null;
    public string $role = 'cashier';
    public string $password = '';
    public bool $is_active = true;

    public function assignableRoles(): array
    {
        return auth()->user()->isAdmin() ? Role::cases() : [Role::Cashier];
    }

    public function canManage(User $target): bool
    {
        $me = auth()->user();

        return $target->establishment_id === $me->establishment_id
            && ($me->isAdmin() || $target->role === Role::Cashier);
    }

    private function findManageable(int $id): User
    {
        $user = User::where('establishment_id', auth()->user()->establishment_id)->findOrFail($id);
        abort_unless($this->canManage($user), 403);

        return $user;
    }

    public function create(): void
    {
        $this->reset('editingId', 'name', 'email', 'phone', 'role', 'password', 'is_active');
        $this->resetValidation();
        Flux::modal('staff')->show();
    }

    public function edit(int $id): void
    {
        $u = $this->findManageable($id);
        $this->fill(['editingId' => $u->id, 'name' => $u->name, 'email' => $u->email, 'phone' => $u->phone, 'role' => $u->role->value, 'password' => '', 'is_active' => $u->is_active]);
        $this->resetValidation();
        Flux::modal('staff')->show();
    }

    public function save(): void
    {
        $allowed = array_map(fn (Role $r) => $r->value, $this->assignableRoles());

        $data = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->editingId)],
            'phone' => ['nullable', 'string', 'max:40'],
            'role' => ['required', Rule::in($allowed)],
            'password' => [$this->editingId ? 'nullable' : 'required', Password::min(8)],
            'is_active' => ['boolean'],
        ], [], ['name' => 'nom', 'role' => 'rôle', 'phone' => 'téléphone']);

        if ($this->editingId === auth()->id()) {
            // On ne peut ni se rétrograder ni se désactiver soi-même.
            $data['role'] = auth()->user()->role->value;
            $data['is_active'] = true;
        }

        if (blank($data['password'])) {
            unset($data['password']);
        } else {
            $data['password'] = Hash::make($data['password']);
        }

        if ($this->editingId) {
            $this->findManageable($this->editingId)->update($data);
        } else {
            User::create($data + ['establishment_id' => auth()->user()->establishment_id, 'email_verified_at' => now()]);
        }

        Flux::modal('staff')->close();
        Flux::toast('Compte enregistré.', variant: 'success');
    }

    public function toggleActive(int $id): void
    {
        $user = $this->findManageable($id);
        if ($user->id === auth()->id()) {
            Flux::toast('Vous ne pouvez pas désactiver votre propre compte.', variant: 'danger');

            return;
        }
        $user->update(['is_active' => ! $user->is_active]);
        Flux::toast($user->is_active ? 'Compte réactivé.' : 'Compte désactivé.');
    }

    public function render()
    {
        $users = User::where('establishment_id', auth()->user()->establishment_id)
            ->orderByRaw("CASE role WHEN 'admin' THEN 1 WHEN 'manager' THEN 2 ELSE 3 END")
            ->orderBy('name')
            ->get();

        $sales = Order::whereDate('closed_at', today())->where('status', 'closed')
            ->selectRaw('user_id, COUNT(*) as c, SUM(total) as total')->groupBy('user_id')->get()->keyBy('user_id');

        return view('livewire.manager.staff', [
            'users' => $users,
            'roles' => $this->assignableRoles(),
            'sales' => $sales,
        ]);
    }
}
