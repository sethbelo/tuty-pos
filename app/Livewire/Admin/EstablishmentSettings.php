<?php

namespace App\Livewire\Admin;

use Flux\Flux;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
#[Title('Établissement & reçus')]
class EstablishmentSettings extends Component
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
    public string $currency = 'FC';
    public int $currency_decimals = 0;
    public string $tax_rate = '0';
    public ?string $receipt_header = null;
    public ?string $receipt_footer = null;
    public ?string $receipt_legal = null;
    public string $receipt_format = '80';
    public bool $receipt_show_logo = true;

    public $logo;

    public function mount(): void
    {
        $e = auth()->user()->establishment;
        $this->fill($e->only([
            'name', 'legal_name', 'address', 'city', 'phone', 'email', 'tax_id', 'registry_number', 'currency',
            'currency_decimals', 'receipt_header', 'receipt_footer', 'receipt_legal', 'receipt_format', 'receipt_show_logo',
        ]));
        $this->tax_rate = (string) (float) $e->tax_rate;
    }

    public function save(): void
    {
        $data = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'legal_name' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:255'],
            'tax_id' => ['nullable', 'string', 'max:100'],
            'registry_number' => ['nullable', 'string', 'max:100'],
            'currency' => ['required', 'string', 'max:10'],
            'currency_decimals' => ['required', 'integer', 'between:0,3'],
            'tax_rate' => ['required', 'numeric', 'between:0,100'],
            'receipt_header' => ['nullable', 'string', 'max:500'],
            'receipt_footer' => ['nullable', 'string', 'max:500'],
            'receipt_legal' => ['nullable', 'string', 'max:1000'],
            'receipt_format' => ['required', 'in:58,80,a4'],
            'receipt_show_logo' => ['boolean'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,svg,webp', 'max:1024'],
        ], [], ['name' => 'nom', 'currency' => 'devise', 'tax_rate' => 'taux de taxe']);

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
        Flux::toast('Paramètres enregistrés.', variant: 'success');
    }

    public function removeLogo(): void
    {
        $establishment = auth()->user()->establishment;
        if ($establishment->logo_path) {
            Storage::disk('public')->delete($establishment->logo_path);
            $establishment->update(['logo_path' => null]);
        }
        Flux::toast('Logo supprimé.');
    }

    public function render()
    {
        return view('livewire.admin.establishment-settings', [
            'establishment' => auth()->user()->establishment,
            'sampleOrder' => \App\Models\Order::where('status', 'closed')->latest('closed_at')->first(),
        ]);
    }
}
