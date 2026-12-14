<div class="small">
    @if ($establishment->legal_name && $establishment->legal_name !== $establishment->name){{ $establishment->legal_name }}<br>@endif
    @if ($establishment->address){{ $establishment->address }}@if ($establishment->city), {{ $establishment->city }}@endif<br>@elseif ($establishment->city){{ $establishment->city }}<br>@endif
    @if ($establishment->phone)Tél. {{ $establishment->phone }}@endif @if ($establishment->email) · {{ $establishment->email }}@endif
    @if ($establishment->tax_id || $establishment->registry_number)
        <br>@if ($establishment->tax_id)NIF : {{ $establishment->tax_id }}@endif @if ($establishment->registry_number) · RCCM : {{ $establishment->registry_number }}@endif
    @endif
</div>
