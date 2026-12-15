<?php

namespace App\Livewire\Settings;

use App\Enums\Role;
use Flux\Flux;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Onglet « Profil » : photo, poste et page d'accueil après connexion. */
class Profile extends Component
{
    use WithFileUploads;

    public $avatar;
    public ?string $job_title = null;
    public string $home = 'auto';

    public function mount(): void
    {
        $user = auth()->user();
        $this->job_title = $user->job_title;
        $this->home = $user->preference('home');
    }

    public function save(): void
    {
        $user = auth()->user();
        $homes = $user->hasRole(Role::Manager) ? 'auto,pos,manager' : 'auto,pos';

        $data = $this->validate([
            'avatar' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'job_title' => ['nullable', 'string', 'max:100'],
            'home' => ['required', 'in:'.$homes],
        ], [], ['avatar' => 'photo', 'job_title' => 'poste', 'home' => 'page d\'accueil']);

        $attributes = [
            'job_title' => $data['job_title'],
            'preferences' => array_merge($user->preferences ?? [], ['home' => $data['home']]),
        ];

        if ($this->avatar) {
            if ($user->avatar_path) {
                Storage::disk('public')->delete($user->avatar_path);
            }
            $attributes['avatar_path'] = $this->avatar->store('avatars/'.$user->id, 'public');
            $this->avatar = null;
        }

        $user->update($attributes);
        Flux::toast('Profil enregistré.', variant: 'success');
    }

    public function removeAvatar(): void
    {
        $user = auth()->user();
        if ($user->avatar_path) {
            Storage::disk('public')->delete($user->avatar_path);
            $user->update(['avatar_path' => null]);
        }
        Flux::toast('Photo supprimée.');
    }

    public function render()
    {
        return view('livewire.settings.profile', ['user' => auth()->user()->fresh()]);
    }
}
