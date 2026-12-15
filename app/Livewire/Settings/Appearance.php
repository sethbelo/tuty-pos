<?php

namespace App\Livewire\Settings;

use App\Models\User;
use Illuminate\Validation\Rule;
use Livewire\Component;

/** Onglet « Interface & thème » : préférences d'affichage propres à chaque utilisateur. */
class Appearance extends Component
{
    public string $theme = 'system';
    public string $accent = 'orange';
    public string $layout = 'sidebar';
    public string $density = 'normal';

    public function mount(): void
    {
        $user = auth()->user();
        foreach (['theme', 'accent', 'layout', 'density'] as $key) {
            $this->{$key} = $user->preference($key);
        }
    }

    public function save(): void
    {
        $data = $this->validate([
            'theme' => ['required', 'in:light,dark,system'],
            'accent' => ['required', Rule::in(array_keys(User::ACCENTS))],
            'layout' => ['required', 'in:sidebar,topbar'],
            'density' => ['required', 'in:compact,normal,large'],
        ]);

        $user = auth()->user();
        $user->update(['preferences' => array_merge($user->preferences ?? [], $data)]);

        session()->flash('settings-toast', 'Apparence enregistrée.');
        // Rechargement complet : la mise en page, la couleur et la taille du texte s'appliquent à tout l'écran.
        $this->redirect(route('settings', ['onglet' => 'apparence']));
    }

    public function render()
    {
        return view('livewire.settings.appearance', ['accents' => User::ACCENTS]);
    }
}
