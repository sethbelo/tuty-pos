<form wire:submit="save" class="space-y-8">
    <flux:callout icon="papi-lock" color="zinc">
        <flux:callout.text>Les clés et mots de passe sont chiffrés dans la base de données et ne sont jamais réaffichés. Laissez un champ vide pour conserver la valeur enregistrée.</flux:callout.text>
    </flux:callout>

    <x-settings.section icon="papi-trending" title="API de taux de change" description="Utilisée par le bouton « Taux du marché » et la mise à jour automatique quotidienne.">
        <flux:input wire:model="config.exchange_api_url" label="Adresse de l'API" icon="papi-link" description="{base} et {quote} sont remplacés par les codes devise (ex. USD et CDF). Par défaut : open.er-api.com, gratuit et sans clé." />
        <x-settings.secret key="exchange_api_key" label="Clé d'API (facultative, envoyée en en-tête Bearer)" :saved="$hasSecret['exchange_api_key']" />
        <div class="flex flex-wrap items-center gap-3">
            <flux:button size="sm" icon="papi-bolt" wire:click="testExchangeApi" wire:loading.attr="disabled" wire:target="testExchangeApi">Tester la connexion</flux:button>
            @if ($testResult)
                <flux:badge color="green" icon="papi-check-circle">{{ $testResult }}</flux:badge>
            @endif
        </div>
    </x-settings.section>

    <x-settings.section icon="papi-phone" title="Paiement mobile" description="Identifiants du fournisseur de Mobile Money (M-Pesa, Orange Money, Airtel Money…).">
        <div class="grid gap-5 @lg:grid-cols-2">
            <flux:select wire:model="config.mobile_money_provider" label="Fournisseur" placeholder="Aucun">
                <flux:select.option value="">Aucun</flux:select.option>
                <flux:select.option value="mpesa">M-Pesa (Vodacom)</flux:select.option>
                <flux:select.option value="orange">Orange Money</flux:select.option>
                <flux:select.option value="airtel">Airtel Money</flux:select.option>
                <flux:select.option value="afrimoney">Afrimoney</flux:select.option>
                <flux:select.option value="other">Autre</flux:select.option>
            </flux:select>
            <flux:input wire:model="config.mobile_money_merchant" label="Code marchand / numéro" />
            <x-settings.secret key="mobile_money_key" label="Clé d'API" :saved="$hasSecret['mobile_money_key']" />
            <x-settings.secret key="mobile_money_secret" label="Secret d'API" :saved="$hasSecret['mobile_money_secret']" />
        </div>
    </x-settings.section>

    <x-settings.section icon="papi-text-bubble" title="SMS" description="Passerelle d'envoi de SMS (reçus, alertes de stock).">
        <div class="grid gap-5 @lg:grid-cols-2">
            <flux:select wire:model="config.sms_provider" label="Fournisseur" placeholder="Aucun">
                <flux:select.option value="">Aucun</flux:select.option>
                <flux:select.option value="africastalking">Africa's Talking</flux:select.option>
                <flux:select.option value="twilio">Twilio</flux:select.option>
                <flux:select.option value="infobip">Infobip</flux:select.option>
                <flux:select.option value="other">Autre</flux:select.option>
            </flux:select>
            <flux:input wire:model="config.sms_sender" label="Nom d'expéditeur" placeholder="TUTYPOS" />
            <x-settings.secret key="sms_key" label="Clé d'API" :saved="$hasSecret['sms_key']" />
        </div>
    </x-settings.section>

    <x-settings.section icon="papi-mail" title="E-mail (SMTP)" description="Serveur d'envoi des factures et devis par e-mail.">
        <div class="grid gap-5 @lg:grid-cols-[minmax(0,1fr)_8rem]">
            <flux:input wire:model="config.smtp_host" label="Serveur" placeholder="smtp.exemple.com" />
            <flux:input wire:model="config.smtp_port" type="number" label="Port" placeholder="587" />
        </div>
        <div class="grid gap-5 @lg:grid-cols-2">
            <flux:input wire:model="config.smtp_username" label="Identifiant" autocomplete="off" />
            <x-settings.secret key="smtp_password" label="Mot de passe" :saved="$hasSecret['smtp_password']" />
        </div>
        <flux:input wire:model="config.smtp_from" type="email" label="Adresse d'expédition" icon="papi-mail" />
    </x-settings.section>

    <x-settings.section icon="papi-cloud-sending" title="Webhook" description="Adresse prévenue de vos ventes par un système externe (comptabilité, tableau de bord).">
        <flux:input wire:model="config.webhook_url" label="URL du webhook" icon="papi-link" placeholder="https://…" />
        <x-settings.secret key="webhook_secret" label="Secret de signature" :saved="$hasSecret['webhook_secret']" />
    </x-settings.section>

    <x-settings.actions />
</form>
