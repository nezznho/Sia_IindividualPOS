@extends('layouts.app')

@section('title', 'Integrations')

@section('breadcrumb')
    <ol class="breadcrumb border-0 m-0">
        <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
        <li class="breadcrumb-item active">Integrations</li>
    </ol>
@endsection

@section('content')
    <div class="container-fluid">
        <div class="row mb-3">
            <div class="col-md-6 mb-2">
                <div class="card h-100">
                    <div class="card-body py-2">
                        <strong>Sales → Payment:</strong>
                        @foreach (['synced' => 'success', 'pending' => 'warning', 'failed' => 'danger'] as $status => $color)
                            <span class="badge badge-{{ $color }} ml-1">{{ $status }}: {{ $stats['payment'][$status] ?? 0 }}</span>
                        @endforeach
                        <span class="badge badge-secondary ml-1">never sent: {{ $stats['payment'][''] ?? 0 }}</span>
                    </div>
                </div>
            </div>
            <div class="col-md-6 mb-2">
                <div class="card h-100">
                    <div class="card-body py-2">
                        <strong>Customers → CRM:</strong>
                        @foreach (['synced' => 'success', 'pending' => 'warning', 'failed' => 'danger'] as $status => $color)
                            <span class="badge badge-{{ $color }} ml-1">{{ $status }}: {{ $stats['crm'][$status] ?? 0 }}</span>
                        @endforeach
                        <span class="badge badge-secondary ml-1">never sent: {{ $stats['crm'][''] ?? 0 }}</span>
                    </div>
                </div>
            </div>
        </div>

        @foreach ($systems as $s)
            <div class="card mb-4">
                <div class="card-header d-flex flex-wrap align-items-center">
                    <h5 class="mb-0 mr-3">{{ $s['label'] }} <small class="text-muted">({{ $s['owner'] }})</small></h5>

                    @if (! $s['configured'])
                        <span class="badge badge-secondary">Not configured</span>
                    @elseif ($s['health']['ok'])
                        <span class="badge badge-success">Online · HTTP {{ $s['health']['status'] }} · {{ $s['health']['ms'] }} ms</span>
                    @else
                        <span class="badge badge-danger">Offline · {{ $s['health']['status'] ? 'HTTP ' . $s['health']['status'] : 'no answer' }}</span>
                    @endif

                    <div class="ml-auto mt-2 mt-md-0">
                        <form class="d-inline" method="POST" action="{{ route('integrations.test', $s['key']) }}">
                            @csrf
                            <button class="btn btn-sm btn-outline-primary">Test connection</button>
                        </form>
                        <form class="d-inline" method="POST" action="{{ route('integrations.sync', $s['key']) }}">
                            @csrf
                            <button class="btn btn-sm btn-primary" @disabled(! $s['configured'])>Sync now</button>
                        </form>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row small mb-3">
                        <div class="col-md-4"><strong>Base URL:</strong> <code>{{ $s['base_url'] ?? '(not set)' }}</code></div>
                        <div class="col-md-3"><strong>Configured:</strong> {{ $s['configured'] ? 'Yes' : 'No' }} · key <code>{{ $s['key_masked'] }}</code></div>
                        <div class="col-md-3"><strong>Last successful call:</strong> {{ $s['last_success'] ? \Illuminate\Support\Carbon::parse($s['last_success'])->diffForHumans() : 'never' }}</div>
                        @if ($s['health'] && ! $s['health']['ok'] && $s['health']['error'])
                            <div class="col-md-12 text-danger mt-1"><strong>Health error:</strong> {{ \Illuminate\Support\Str::limit($s['health']['error'], 200) }}</div>
                        @endif
                    </div>

                    <div class="table-responsive">
                        <table class="table table-sm table-bordered mb-0 small">
                            <thead class="thead-light">
                                <tr><th>Time</th><th>Method</th><th>URL</th><th>Status</th><th>ms</th><th>Error</th></tr>
                            </thead>
                            <tbody>
                                @forelse ($s['logs'] as $log)
                                    <tr>
                                        <td class="text-nowrap">{{ $log->created_at?->format('Y-m-d H:i:s') }}</td>
                                        <td>{{ $log->method }}</td>
                                        <td class="text-break">{{ $log->url }}</td>
                                        <td>
                                            <span class="badge badge-{{ $log->isSuccess() ? 'success' : ($log->status_code ? 'warning' : 'danger') }}">
                                                {{ $log->status_code ?? 'no answer' }}
                                            </span>
                                        </td>
                                        <td>{{ $log->duration_ms }}</td>
                                        <td class="text-break">{{ \Illuminate\Support\Str::limit($log->error, 120) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="text-center text-muted">No calls yet.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endsection
