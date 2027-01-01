@php
    $q = \App\Models\Order::query();
    if ($theme === 'vendeur') { $q->where('seller_id', auth()->id()); }
    $total = (clone $q)->where('status', '!=', 'cancelled')->count();
    $done = (clone $q)->where('status', 'delivered')->count();
    $rate = $total ? (int) round($done * 100 / $total) : 0;
    $last = (clone $q)->latest()->take(3)->get();
@endphp
<section class="gl-top">
    <div class="gl-hero">
        <div><h2>Bonjour {{ explode(' ', auth()->user()->name)[0] }} 👋</h2><p class="mb-0">{{ $done }} commande(s) livrée(s) sur {{ $total }} au total.</p></div>
        <div class="gl-ring" style="--p: {{ $rate }}"><b>{{ $rate }}%</b></div>
    </div>
    <div class="ui-card p-3">
        <strong>{{ now()->locale('fr')->translatedFormat('l d F') }}</strong>
        <div class="gl-week">@for($i = 0; $i < 7; $i++)@php $d = now()->startOfWeek()->addDays($i); @endphp<span class="{{ $d->isToday() ? 'on' : '' }}">{{ $d->format('d') }}</span>@endfor</div>
        @forelse($last as $o)<div class="small d-flex justify-content-between gap-2"><span class="text-truncate">{{ $o->order_number }}</span><span>{{ $o->status_label }}</span></div>@empty<div class="small">Aucune commande récente.</div>@endforelse
    </div>
</section>
