<?php

namespace App\Livewire\Settings;

use App\Enums\Permission;
use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Panneau de paramètres à onglets.
 * Les onglets « Mon compte » sont ouverts à tous ; les onglets de l'établissement
 * n'apparaissent qu'avec la permission correspondante.
 */
#[Layout('layouts.app')]
#[Title('Paramètres')]
class Index extends Component
{
    #[Url(as: 'onglet', history: true)]
    public string $tab = '';

    /** @return array<string, array{label: string, icon: string, description: string, group: string, component: string}> */
    public function tabs(): array
    {
        return static::tabsFor(auth()->user());
    }

    /** Onglets accessibles à un utilisateur (aussi utilisés par la recherche globale). */
    public static function tabsFor(User $user): array
    {
        $can = fn (Permission ...$permissions) => collect($permissions)->contains(fn ($p) => $user->hasPermission($p));

        $tabs = [
            'etablissement' => ['Établissement', 'papi-pillar', 'Identité, coordonnées et logo', 'Établissement', 'settings.establishment', $can(Permission::SettingsManage)],
            'devise' => ['Devise & taux de change', 'papi-piggy-bank', 'Devise, taxes et cours du dollar', 'Établissement', 'settings.currency', $can(Permission::SettingsManage, Permission::ExchangeRateManage)],
            'utilisateurs' => ['Utilisateurs & permissions', 'papi-users', 'Comptes, rôles et droits', 'Établissement', 'settings.users', $can(Permission::StaffManage)],
            'documents' => ['Reçus, factures & devis', 'papi-paper', 'Tickets, numérotation et mentions', 'Établissement', 'settings.documents', $can(Permission::SettingsManage)],
            'api' => ['API & intégrations', 'papi-code', 'Change, paiement mobile, SMS, e-mail', 'Établissement', 'settings.integrations', $can(Permission::SettingsManage)],
            'apparence' => ['Interface & thème', 'papi-palette', 'Mise en page, thème et couleur', 'Mon compte', 'settings.appearance', true],
            'profil' => ['Profil', 'papi-user', 'Photo, poste et page d\'accueil', 'Mon compte', 'settings.profile', true],
            'informations' => ['Informations personnelles', 'papi-info-box', 'Nom, e-mail et téléphone', 'Mon compte', 'profile.update-profile-information-form', true],
            'securite' => ['Mot de passe', 'papi-password', 'Sécurité de votre compte', 'Mon compte', 'profile.update-password-form', true],
        ];

        return collect($tabs)
            ->filter(fn ($t) => $t[5])
            ->map(fn ($t) => ['label' => $t[0], 'icon' => $t[1], 'description' => $t[2], 'group' => $t[3], 'component' => $t[4]])
            ->all();
    }

    public function mount(): void
    {
        $this->ensureValidTab();
    }

    public function updatedTab(): void
    {
        $this->ensureValidTab();
    }

    public function select(string $tab): void
    {
        $this->tab = $tab;
        $this->ensureValidTab();
    }

    private function ensureValidTab(): void
    {
        $tabs = $this->tabs();
        if (! array_key_exists($this->tab, $tabs)) {
            $this->tab = array_key_first($tabs);
        }
    }

    public function render()
    {
        $tabs = $this->tabs();

        return view('livewire.settings.index', [
            'tabs' => $tabs,
            'groups' => collect($tabs)->groupBy('group', preserveKeys: true),
            'current' => $tabs[$this->tab],
        ]);
    }
}
