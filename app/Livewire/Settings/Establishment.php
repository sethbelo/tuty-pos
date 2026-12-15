<?php

namespace App\Livewire\Settings;

use App\Enums\Permission;
use Flux\Flux;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Onglet « Établissement » : identité, coordonnées légales et logo. */
class Establishment extends Component
{
    use WithFileUploads;

    public string $name = '';
    public ?string $legal_name = null;
    public ?string $address = null;
    public ?string $city = null;
    public ?string $phone = null;
    public ?string $email = null;
    public ?string $tax_id = null;
    public ?string $registry_number = null;

    public $logo;

    public function mount(): void
    {
        $this->authorize(Permission::SettingsManage->value);
        $this->fill(auth()->user()->establishment->only([
            'name', 'legal_name', 'address', 'city', 'phone', 'email', 'tax_id', 'registry_number',
        ]));
    }

    public function save(): void
    {
        $this->authorize(Permission::SettingsManage->value);

        $data = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'legal_name' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:255'],
            'tax_id' => ['nullable', 'string', 'max:100'],
            'registry_number' => ['nullable', 'string', 'max:100'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,svg,webp', 'max:1024'],
        ], [], ['name' => 'nom commercial', 'email' => 'e-mail', 'phone' => 'téléphone']);

        $establishment = auth()->user()->establishment;
        unset($data['logo']);

        if ($this->logo) {
            if ($establishment->logo_path) {
                Storage::disk('public')->delete($establishment->logo_path);
            }
            $data['logo_path'] = $this->logo->store('logos/'.$establishment->id, 'public');
            $this->logo = null;
        }

        $establishment->update($data);
        Flux::toast('Informations de l\'établissement enregistrées.', variant: 'success');
    }

    public function removeLogo(): void
    {
        $this->authorize(Permission::SettingsManage->value);
        $establishment = auth()->user()->establishment;
        if ($establishment->logo_path) {
            Storage::disk('public')->delete($establishment->logo_path);
            $establishment->update(['logo_path' => null]);
        }
        Flux::toast('Logo supprimé.');
    }

    public function render()
    {
        return view('livewire.settings.establishment', ['establishment' => auth()->user()->establishment->fresh()]);
    }
}
