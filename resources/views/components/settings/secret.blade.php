@props(['key', 'label', 'saved' => false])
<flux:field>
    <flux:label>{{ $label }}</flux:label>
    <flux:input type="password" wire:model="secrets.{{ $key }}" icon="papi-lock" viewable autocomplete="off"
        :placeholder="$saved ? '•••••••• enregistrée — laisser vide pour conserver' : 'Non renseignée'" />
    @if ($saved)
        <flux:checkbox wire:model="clear.{{ $key }}" label="Effacer cette clé" class="mt-2" />
    @endif
    <flux:error name="secrets.{{ $key }}" />
</flux:field>
