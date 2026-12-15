<?php

namespace App\Livewire\Layout;

use App\Models\User;
use Illuminate\Validation\Rule;
use Livewire\Component;

/**
 * Réglages rapides d'apparence depuis la barre du haut.
 * Le thème et la couleur s'appliquent tout de suite côté navigateur ;
 * ces actions les enregistrent dans les préférences de l'utilisateur.
 */
class ThemeSwitcher extends Component
{
    public function setTheme(string $theme): void
    {
        validator(['theme' => $theme], ['theme' => ['required', 'in:light,dark,system']])->validate();
        $this->savePreference('theme', $theme);
    }

    public function setAccent(string $accent): void
    {
        validator(['accent' => $accent], ['accent' => ['required', Rule::in(array_keys(User::ACCENTS))]])->validate();
        $this->savePreference('accent', $accent);
    }

    /** Changer de disposition demande un rechargement complet de la page. */
    public function setLayout(string $layout): void
    {
        validator(['layout' => $layout], ['layout' => ['required', 'in:sidebar,topbar']])->validate();
        $this->savePreference('layout', $layout);

        $previous = url()->previous();
        $this->redirect(str_starts_with($previous, request()->root()) ? $previous : route('dashboard'));
    }

    private function savePreference(string $key, string $value): void
    {
        $user = auth()->user();
        $user->update(['preferences' => array_merge($user->preferences ?? [], [$key => $value])]);
    }

    public function render()
    {
        $user = auth()->user();

        return view('livewire.layout.theme-switcher', [
            'theme' => $user->preference('theme'),
            'accent' => $user->preference('accent'),
            'layout' => $user->preference('layout'),
            'accents' => User::ACCENTS,
        ]);
    }
}
