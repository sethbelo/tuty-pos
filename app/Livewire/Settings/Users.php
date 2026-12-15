<?php

namespace App\Livewire\Settings;

use App\Enums\Permission;
use App\Enums\Role;
use Flux\Flux;
use Livewire\Component;

/**
 * Onglet « Utilisateurs & permissions » : comptes (composant Personnel) et
 * permissions par défaut de chaque rôle (administrateur uniquement).
 */
class Users extends Component
{
    /** @var array<string, list<string>> permissions cochées par rôle */
    public array $matrix = [];

    public function mount(): void
    {
        $this->authorize(Permission::StaffManage->value);
        $this->loadMatrix();
    }

    private function loadMatrix(): void
    {
        $establishment = auth()->user()->establishment;
        foreach ([Role::Manager, Role::Cashier] as $role) {
            $this->matrix[$role->value] = $establishment->permissionsFor($role);
        }
    }

    public function savePermissions(): void
    {
        abort_unless(auth()->user()->isAdmin(), 403);

        $clean = [];
        foreach ([Role::Manager, Role::Cashier] as $role) {
            $clean[$role->value] = Permission::sanitize((array) ($this->matrix[$role->value] ?? []), $role);
        }

        auth()->user()->establishment->update(['role_permissions' => $clean]);
        $this->matrix = $clean;
        Flux::toast('Permissions des rôles enregistrées.', variant: 'success');
    }

    public function resetPermissions(): void
    {
        abort_unless(auth()->user()->isAdmin(), 403);
        auth()->user()->establishment->update(['role_permissions' => null]);
        $this->loadMatrix();
        Flux::toast('Permissions par défaut rétablies.');
    }

    public function render()
    {
        return view('livewire.settings.users', [
            'permissions' => collect(Permission::cases())->groupBy(fn (Permission $p) => $p->group()),
            // Serveurs et cuisine n'ont aucune permission de caisse ou de gestion.
            'roles' => array_values(array_filter(Role::cases(), fn (Role $r) => ! $r->isService())),
        ]);
    }
}
