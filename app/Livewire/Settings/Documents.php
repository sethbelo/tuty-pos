<?php

namespace App\Livewire\Settings;

use App\Enums\OrderStatus;
use App\Enums\Permission;
use App\Models\Establishment;
use App\Models\Order;
use Flux\Flux;
use Livewire\Component;

/** Onglet « Reçus, factures & devis » : tickets de caisse, numérotation et mentions des factures et devis. */
class Documents extends Component
{
    public ?string $receipt_header = null;
    public ?string $receipt_footer = null;
    public ?string $receipt_legal = null;
    public string $receipt_format = '80';
    public bool $receipt_show_logo = true;

    public array $invoice = [];

    public function mount(): void
    {
        $this->authorize(Permission::SettingsManage->value);
        $e = auth()->user()->establishment;
        $this->fill($e->only(['receipt_header', 'receipt_footer', 'receipt_legal', 'receipt_format', 'receipt_show_logo']));
        foreach (array_keys(Establishment::INVOICE_DEFAULTS) as $key) {
            $this->invoice[$key] = $e->invoiceSetting($key);
        }
    }

    public function save(): void
    {
        $this->authorize(Permission::SettingsManage->value);

        $data = $this->validate([
            'receipt_header' => ['nullable', 'string', 'max:500'],
            'receipt_footer' => ['nullable', 'string', 'max:500'],
            'receipt_legal' => ['nullable', 'string', 'max:1000'],
            'receipt_format' => ['required', 'in:58,80,a4'],
            'receipt_show_logo' => ['boolean'],
            'invoice.invoice_prefix' => ['nullable', 'string', 'max:12', 'regex:/^[A-Za-z0-9\-\/_.]*$/'],
            'invoice.quote_prefix' => ['nullable', 'string', 'max:12', 'regex:/^[A-Za-z0-9\-\/_.]*$/'],
            'invoice.number_padding' => ['required', 'integer', 'between:1,10'],
            'invoice.quote_validity_days' => ['required', 'integer', 'between:1,365'],
            'invoice.payment_terms' => ['nullable', 'string', 'max:500'],
            'invoice.bank_details' => ['nullable', 'string', 'max:500'],
            'invoice.invoice_notes' => ['nullable', 'string', 'max:1000'],
            'invoice.quote_notes' => ['nullable', 'string', 'max:1000'],
            'invoice.show_signature' => ['boolean'],
        ], [
            'invoice.*.regex' => 'Lettres, chiffres et - / _ . uniquement.',
        ], [
            'invoice.invoice_prefix' => 'préfixe des factures',
            'invoice.quote_prefix' => 'préfixe des devis',
            'invoice.number_padding' => 'nombre de chiffres',
            'invoice.quote_validity_days' => 'durée de validité',
        ]);

        $invoice = $data['invoice'];
        unset($data['invoice']);
        $invoice['number_padding'] = (int) $invoice['number_padding'];
        $invoice['quote_validity_days'] = (int) $invoice['quote_validity_days'];
        $invoice['show_signature'] = (bool) $invoice['show_signature'];

        auth()->user()->establishment->update($data + ['invoice_settings' => $invoice]);
        Flux::toast('Réglages des documents enregistrés.', variant: 'success');
    }

    public function render()
    {
        $padding = max(1, min(10, (int) ($this->invoice['number_padding'] ?? 6)));

        return view('livewire.settings.documents', [
            'sampleClosed' => Order::where('status', OrderStatus::Closed)->latest('closed_at')->first(),
            'sampleOpen' => Order::where('status', OrderStatus::Open)->latest()->first(),
            'invoiceExample' => ($this->invoice['invoice_prefix'] ?? '').str_pad('42', $padding, '0', STR_PAD_LEFT),
            'quoteExample' => ($this->invoice['quote_prefix'] ?? '').str_pad('42', $padding, '0', STR_PAD_LEFT),
        ]);
    }
}
