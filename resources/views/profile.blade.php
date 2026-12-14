<x-app-layout>
    <x-slot name="header">
        <flux:heading size="xl">Mon profil</flux:heading>
        <flux:text>Vos informations de connexion.</flux:text>
    </x-slot>

    <div class="max-w-2xl space-y-6">
        <flux:card>
            <livewire:profile.update-profile-information-form />
        </flux:card>
        <flux:card>
            <livewire:profile.update-password-form />
        </flux:card>
    </div>
</x-app-layout>
