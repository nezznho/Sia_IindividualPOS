@extends('layouts.app')

@section('title', 'Low Stock - Warehouse')

@section('breadcrumb')
    <ol class="breadcrumb border-0 m-0">
        <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
        <li class="breadcrumb-item"><a href="{{ route('products.index') }}">Products</a></li>
        <li class="breadcrumb-item active">Low Stock: Request from Warehouse</li>
    </ol>
@endsection

@section('content')
    <div class="container-fluid">
        @unless ($inventoryOk)
            <div class="alert alert-warning">
                Warehouse stock is unavailable right now ({{ $inventoryError }}). POS stock is still shown below.
            </div>
        @endunless

        <div class="card mb-4">
            <div class="card-header"><strong>POS products at or below their alert quantity</strong></div>
            <div class="card-body table-responsive">
                <table class="table table-bordered table-sm mb-0">
                    <thead class="thead-light">
                        <tr>
                            <th>Code</th><th>Product</th><th>Category</th>
                            <th class="text-center">POS stock</th><th class="text-center">Alert at</th>
                            <th class="text-center">Warehouse stock</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($products as $row)
                            @php($p = $row['product'])
                            <tr>
                                <td>{{ $p->product_code }}</td>
                                <td><a href="{{ route('products.show', $p->id) }}">{{ $p->product_name }}</a></td>
                                <td>{{ $p->category?->category_name }}</td>
                                <td class="text-center"><span class="badge badge-danger">{{ $p->product_quantity }} {{ $p->product_unit }}</span></td>
                                <td class="text-center">{{ $p->product_stock_alert }}</td>
                                <td class="text-center">
                                    @if (! $inventoryOk)
                                        <span class="text-muted">unavailable</span>
                                    @elseif ($row['warehouse'] === null)
                                        <span class="text-muted">not in warehouse</span>
                                    @else
                                        <span class="badge badge-{{ ($row['warehouse']['quantity'] ?? 0) > 0 ? 'success' : 'secondary' }}">
                                            {{ $row['warehouse']['quantity'] ?? '?' }}
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted">No POS products are low on stock.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><strong>Warehouse items at or below their stock limit</strong> <small class="text-muted">(Inventory system)</small></div>
            <div class="card-body table-responsive">
                <table class="table table-bordered table-sm mb-0">
                    <thead class="thead-light"><tr><th>Code</th><th>Item</th><th class="text-center">Warehouse stock</th></tr></thead>
                    <tbody>
                        @forelse ($warehouseLowStock as $item)
                            <tr>
                                <td>{{ \App\Integrations\InventoryClient::code($item) ?? '-' }}</td>
                                <td>{{ \App\Integrations\InventoryClient::name($item) ?? '-' }}</td>
                                <td class="text-center">{{ \App\Integrations\InventoryClient::quantity($item) ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-center text-muted">{{ $inventoryOk ? 'No warehouse items are low on stock.' : 'Unavailable.' }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
