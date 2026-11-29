@extends('layouts.app')

@section('title', 'Dashboard')

@section('breadcrumb')
    <ol class="breadcrumb border-0 m-0">
        <li class="breadcrumb-item active">Dashboard · Daily Sales Summary</li>
    </ol>
@endsection

@section('content')
    @php($s = $summary)
    <div class="container-fluid">
        <div class="d-flex flex-wrap align-items-center mb-3">
            <h4 class="mb-0 mr-3">Daily Summary &mdash; {{ \Illuminate\Support\Carbon::parse($s['date'])->format('l, d M Y') }}</h4>
            <form class="form-inline ml-auto" method="GET" action="{{ route('home') }}">
                <input type="date" name="date" value="{{ $s['date'] }}" class="form-control form-control-sm mr-2">
                <button class="btn btn-sm btn-primary">Show</button>
                @if ($s['date'] !== now()->toDateString())
                    <a href="{{ route('home') }}" class="btn btn-sm btn-link">Today</a>
                @endif
            </form>
        </div>

        <div class="row">
            @foreach ([
                ['Sales', $s['sales_count'], null, 'primary', 'bi-receipt'],
                ['Total Sales', $s['total_sales'], true, 'success', 'bi-cash-stack'],
                ['Total Paid', $s['total_paid'], true, 'info', 'bi-wallet2'],
                ['Total Due', $s['total_due'], true, $s['total_due'] > 0 ? 'warning' : 'secondary', 'bi-hourglass-split'],
            ] as [$label, $value, $isMoney, $color, $icon])
                <div class="col-md-6 col-lg-3">
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-body d-flex align-items-center">
                            <div class="bg-{{ $color }} text-white p-3 mr-3 rounded"><i class="bi {{ $icon }}" style="font-size: 1.5rem;"></i></div>
                            <div>
                                <div class="text-value text-{{ $color }}" style="font-size: 1.35rem; font-weight: 600;">
                                    {{ $isMoney ? format_currency($value) : $value }}
                                </div>
                                <div class="text-muted text-uppercase font-weight-bold small">{{ $label }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="row">
            <div class="col-lg-4">
                <div class="card mb-4">
                    <div class="card-header"><strong>By payment status</strong></div>
                    <ul class="list-group list-group-flush">
                        @foreach ($s['by_payment_status'] as $status => $row)
                            <li class="list-group-item d-flex justify-content-between">
                                <span><span class="badge badge-{{ ['Paid' => 'success', 'Partial' => 'warning', 'Unpaid' => 'danger'][$status] }}">{{ $status }}</span> × {{ $row['count'] }}</span>
                                <strong>{{ format_currency($row['total']) }}</strong>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <div class="card mb-4">
                    <div class="card-header"><strong>By payment method</strong></div>
                    <ul class="list-group list-group-flush">
                        @forelse ($s['by_payment_method'] as $method => $row)
                            <li class="list-group-item d-flex justify-content-between">
                                <span>{{ $method }} × {{ $row['count'] }}</span>
                                <span>{{ format_currency($row['total']) }} <small class="text-muted">(paid {{ format_currency($row['paid']) }})</small></span>
                            </li>
                        @empty
                            <li class="list-group-item text-muted">No sales on this date.</li>
                        @endforelse
                    </ul>
                </div>

                <div class="card mb-4">
                    <div class="card-body small">
                        <div class="d-flex justify-content-between"><span>Sale returns</span><strong>{{ $s['returns_count'] }} · {{ format_currency($s['returns_total']) }}</strong></div>
                        <div class="d-flex justify-content-between"><span>Quotations (bulk orders)</span><strong>{{ $s['quotations_count'] }}</strong></div>
                        <div class="d-flex justify-content-between"><span>Products / Customers</span><strong>{{ $s['products_count'] }} / {{ $s['customers_count'] }}</strong></div>
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="card mb-4 {{ $s['low_stock_count'] ? 'border-danger' : '' }}">
                    <div class="card-header d-flex align-items-center">
                        <strong>Low stock alerts</strong>
                        <span class="badge badge-{{ $s['low_stock_count'] ? 'danger' : 'success' }} ml-2">{{ $s['low_stock_count'] }}</span>
                        <a href="{{ route('warehouse.low-stock') }}" class="ml-auto small">Request from warehouse &rarr;</a>
                    </div>
                    <div class="card-body p-0 table-responsive">
                        <table class="table table-sm mb-0">
                            <thead class="thead-light"><tr><th>Code</th><th>Product</th><th class="text-center">Stock</th><th class="text-center">Alert at</th></tr></thead>
                            <tbody>
                                @forelse ($s['low_stock_products'] as $p)
                                    <tr>
                                        <td>{{ $p['code'] }}</td>
                                        <td><a href="{{ route('products.show', $p['id']) }}">{{ $p['name'] }}</a></td>
                                        <td class="text-center"><span class="badge badge-danger">{{ $p['stock'] }} {{ $p['unit'] }}</span></td>
                                        <td class="text-center">{{ $p['stock_alert'] }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-center text-muted">All products are above their alert quantity.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="card mb-4">
                    <div class="card-header"><strong>Sales on this date</strong></div>
                    <div class="card-body p-0 table-responsive">
                        <table class="table table-sm table-hover mb-0">
                            <thead class="thead-light">
                                <tr><th>Reference</th><th>Customer</th><th>Method</th><th>Status</th><th class="text-right">Total</th><th class="text-right">Paid</th><th class="text-right">Due</th></tr>
                            </thead>
                            <tbody>
                                @forelse ($sales as $sale)
                                    <tr>
                                        <td><a href="{{ route('sales.show', $sale->id) }}">{{ $sale->reference }}</a></td>
                                        <td>{{ $sale->customer_name }}</td>
                                        <td>{{ $sale->payment_method }}</td>
                                        <td><span class="badge badge-{{ ['Paid' => 'success', 'Partial' => 'warning', 'Unpaid' => 'danger'][$sale->payment_status] ?? 'secondary' }}">{{ $sale->payment_status }}</span></td>
                                        <td class="text-right">{{ format_currency($sale->total_amount) }}</td>
                                        <td class="text-right">{{ format_currency($sale->paid_amount) }}</td>
                                        <td class="text-right">{{ format_currency($sale->due_amount) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="7" class="text-center text-muted">No sales on this date.</td></tr>
                                @endforelse
                            </tbody>
                            @if ($sales->count())
                                <tfoot class="font-weight-bold">
                                    <tr>
                                        <td colspan="4" class="text-right">Totals</td>
                                        <td class="text-right">{{ format_currency($s['total_sales']) }}</td>
                                        <td class="text-right">{{ format_currency($s['total_paid']) }}</td>
                                        <td class="text-right">{{ format_currency($s['total_due']) }}</td>
                                    </tr>
                                </tfoot>
                            @endif
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
