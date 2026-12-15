<?php

namespace App\Livewire\Manager;

use App\Enums\Permission;
use App\Enums\Role;
use App\Models\Order;
use App\Models\User;
use Flux\Flux;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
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

    public ?string $job_title = null;

    /** Affiché dans un onglet des paramètres plutôt qu'en page complète. */
    public bool $embedded = false;

    /** Permissions personnalisées (administrateur uniquement). */
    public bool $customPermissions = false;

    public array $userPermissions = [];

    public function mount(): void
    {
        $this->authorize(Permission::StaffManage->value);
    }

    /** Code PIN généré, affiché une seule fois. */
    public ?string $revealedPin = null;

    public ?string $revealedFor = null;

    public function assignableRoles(): array
    {
        return auth()->user()->isAdmin() ? Role::cases() : [Role::Cashier, Role::Waiter, Role::Kitchen];
    }

    public function canManage(User $target): bool
    {
        $me = auth()->user();

        return $target->establishment_id === $me->establishment_id
            && ($me->isAdmin() || in_array($target->role, [Role::Cashier, Role::Waiter, Role::Kitchen], true));
    }

    private function findManageable(int $id): User
    {
        $user = User::where('establishment_id', auth()->user()->establishment_id)->findOrFail($id);
        abort_unless($this->canManage($user), 403);

        return $user;
    }

    public function create(): void
    {
        $this->reset('editingId', 'name', 'email', 'phone', 'role', 'password', 'is_active', 'job_title', 'customPermissions');
        $this->userPermissions = $this->rolePermissions();
        $this->resetValidation();
        Flux::modal('staff')->show();
    }

    public function edit(int $id): void
    {
        $u = $this->findManageable($id);
        $this->fill(['editingId' => $u->id, 'name' => $u->name, 'email' => $u->email, 'phone' => $u->phone, 'role' => $u->role->value, 'password' => '', 'is_active' => $u->is_active, 'job_title' => $u->job_title]);
        $this->customPermissions = is_array($u->permissions);
        $this->userPermissions = $u->permissionList();
        $this->resetValidation();
        Flux::modal('staff')->show();
    }

    /** Permissions par défaut du rôle sélectionné dans le formulaire. */
    public function rolePermissions(): array
    {
        $role = Role::tryFrom($this->role) ?? Role::Cashier;

        return auth()->user()->establishment->permissionsFor($role);
    }

    public function updatedRole(): void
    {
        if (! $this->customPermissions) {
            $this->userPermissions = $this->rolePermissions();
        }
    }

    public function updatedCustomPermissions(bool $value): void
    {
        if (! $value) {
            $this->userPermissions = $this->rolePermissions();
        }
    }

    public function save(): void
    {
        $this->authorize(Permission::StaffManage->value);

        $allowed = array_map(fn (Role $r) => $r->value, $this->assignableRoles());
        // Serveurs et cuisine se connectent par code PIN : e-mail et mot de passe facultatifs.
        $service = Role::tryFrom($this->role)?->isService() ?? false;

        $data = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [$service ? 'nullable' : 'required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->editingId)],
            'phone' => ['nullable', 'string', 'max:40'],
            'role' => ['required', Rule::in($allowed)],
            'password' => [$this->editingId || $service ? 'nullable' : 'required', Password::min(8)],
            'is_active' => ['boolean'],
            'job_title' => ['nullable', 'string', 'max:100'],
        ], [], ['name' => 'nom', 'role' => 'rôle', 'phone' => 'téléphone', 'job_title' => 'poste']);

        if ($this->editingId === auth()->id()) {
            // On ne peut ni se rétrograder ni se désactiver soi-même.
            $data['role'] = auth()->user()->role->value;
            $data['is_active'] = true;
        }

        // Seul l'administrateur personnalise les permissions d'un compte.
        if (auth()->user()->isAdmin()) {
            $data['permissions'] = $this->customPermissions && $data['role'] !== Role::Admin->value
                ? Permission::sanitize($this->userPermissions, Role::from($data['role']))
                : null;
        }

        $data['email'] = $data['email'] ?: null;
        if (blank($data['password']) && $service && ! $this->editingId) {
            // Mot de passe aléatoire : le compte ne se connecte que par code PIN.
            $data['password'] = Hash::make(Str::random(40));
        } elseif (blank($data['password'])) {
            unset($data['password']);
        } else {
            $data['password'] = Hash::make($data['password']);
        }

        if ($this->editingId) {
            $user = $this->findManageable($this->editingId);
            $user->update($data);
            if (! $user->role->canHavePin() && $user->hasPin()) {
                $user->forceFill(['pin_hash' => null])->save();
            }
        } else {
            $user = User::create($data + ['establishment_id' => auth()->user()->establishment_id, 'email_verified_at' => now()]);
        }

        Flux::modal('staff')->close();
        Flux::toast('Compte enregistré.', variant: 'success');

        // Un nouveau serveur ou cuisinier reçoit tout de suite son code.
        if ($service && ! $user->hasPin()) {
            $this->generatePin($user->id);
        }
    }

    /** Crée (ou remplace) le code PIN à 6 chiffres d'un compte de service ou de caisse. */
    public function generatePin(int $id): void
    {
        $this->authorize(Permission::StaffManage->value);
        $user = $this->findManageable($id);
        if (! $user->role->canHavePin()) {
            Flux::toast('Les codes PIN sont réservés aux serveurs, à la cuisine et aux caissiers.', variant: 'danger');

            return;
        }
        $this->revealedPin = $user->regeneratePin();
        $this->revealedFor = $user->name;
        Flux::modal('pin')->show();
    }

    public function revokePin(int $id): void
    {
        $this->authorize(Permission::StaffManage->value);
        $this->findManageable($id)->forceFill(['pin_hash' => null])->save();
        Flux::toast('Code PIN supprimé.');
    }

    public function closePin(): void
    {
        $this->reset('revealedPin', 'revealedFor');
        Flux::modal('pin')->close();
    }

    public function toggleActive(int $id): void
    {
        $this->authorize(Permission::StaffManage->value);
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
            ->orderByRaw("CASE role WHEN 'admin' THEN 1 WHEN 'manager' THEN 2 WHEN 'cashier' THEN 3 WHEN 'waiter' THEN 4 ELSE 5 END")
            ->orderBy('name')
            ->get();

        $sales = Order::whereDate('closed_at', today())->where('status', 'closed')
            ->selectRaw('user_id, COUNT(*) as c, SUM(total) as total')->groupBy('user_id')->get()->keyBy('user_id');

        return view('livewire.manager.staff', [
            'users' => $users,
            'roles' => $this->assignableRoles(),
            'sales' => $sales,
            'assignablePermissions' => Permission::assignableTo(Role::tryFrom($this->role) ?? Role::Cashier),
        ]);
    }
}
