{{-- Payment-system sync status of a sale --}}
@php
    $status = $sale->payment_sync_status;
    $color  = ['synced' => 'success', 'pending' => 'warning', 'failed' => 'danger'][$status] ?? 'secondary';
@endphp
<span class="badge badge-{{ $color }}" title="{{ $sale->payment_sync_error ?: ($sale->external_payment_id ? 'Payment #' . $sale->external_payment_id : '') }}">
    Payment: {{ $status ?? 'not sent' }}@if ($sale->external_payment_id) (#{{ $sale->external_payment_id }})@endif
</span>
