{{-- Active Marketing promotions for cashiers (cached 10 min; never blocks the page) --}}
@php
    try {
        $promotions = \App\Integrations\MarketingClient::make()->activePromotions();
    } catch (\Throwable $e) {
        $promotions = ['ok' => false, 'items' => []];
    }
@endphp

@if ($promotions['ok'] && count($promotions['items']))
    <div class="card border-success mb-3">
        <div class="card-body py-2">
            <strong class="text-success"><i class="bi bi-megaphone"></i> Active promotions:</strong>
            @foreach ($promotions['items'] as $promo)
                <span class="badge badge-success ml-1 p-2" title="{{ $promo['channel'] }} · until {{ $promo['end_date'] ?? 'open-ended' }}">
                    {{ $promo['name'] }}@if ($promo['end_date']) <small>(until {{ $promo['end_date'] }})</small>@endif
                </span>
            @endforeach
        </div>
    </div>
@endif
