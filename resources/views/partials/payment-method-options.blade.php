{{-- Payment methods used across POS, sales, returns, quotations and purchases.
     Usage: @include('partials.payment-method-options', ['selected' => $model->payment_method ?? null]) --}}
@php
    $paymentMethods = ['Cash', 'GCash', 'E-Wallet', 'Card', 'Bank Transfer', 'Other'];
    $selected = $selected ?? null;
@endphp
@foreach ($paymentMethods as $method)
    <option value="{{ $method }}" @selected($selected === $method)>{{ $method }}</option>
@endforeach
{{-- Keep an older value (e.g. "Credit Card", "Cheque") selectable on existing records --}}
@if ($selected && ! in_array($selected, $paymentMethods, true))
    <option value="{{ $selected }}" selected>{{ $selected }}</option>
@endif
