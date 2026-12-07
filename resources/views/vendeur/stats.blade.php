@extends('layouts.dashboard')
@section('title', 'Statistiques')

@section('content')
<x-page-head title="Statistiques" :subtitle="'Du '.$since->format('d/m/Y').' à aujourd\'hui · '.$days.' jours'">
    <x-slot:actions>
        <a href="{{ route('vendeur.stats.export', ['days' => $days]) }}" class="btn btn-soft"><i class="bi bi-file-earmark-spreadsheet me-1"></i>Excel (CSV)</a>
        <a href="{{ route('vendeur.stats.print', ['days' => $days]) }}" target="_blank" class="btn btn-ghost"><i class="bi bi-file-earmark-pdf me-1"></i>PDF / Imprimer</a>
    </x-slot:actions>
</x-page-head>

<div class="chips mb-3">
    @foreach([7 => '7 jours', 30 => '30 jours', 90 => '90 jours'] as $d => $l)
        <a href="{{ route('vendeur.stats', ['days' => $d]) }}" class="chip {{ $days === $d ? 'active' : '' }}">{{ $l }}</a>
    @endforeach
</div>

<div class="kpis">
    <x-stat-card icon="eye" tone="info" label="Vues de produits" :value="number_format($totals['views'], 0, ',', ' ')" hint="visiteurs distincts" />
    <x-stat-card icon="receipt" label="Commandes" :value="$totals['orders']" :hint="$totals['qty'].' article(s) vendu(s)'" />
    <x-stat-card icon="cash-stack" tone="ok" label="Chiffre d'affaires" :value="\App\Support\Stats::money($totals['revenue'])" hint="articles, hors livraison" />
    <x-stat-card icon="graph-up-arrow" tone="warn" label="Conversion" :value="$totals['conversion'] !== null ? str_replace('.', ',', (string) $totals['conversion']).' %' : '—'" hint="vues → commandes" />
</div>

<div class="alert alert-info small rise"><i class="bi bi-info-circle me-1"></i>La <b>conversion</b> est la part des vues qui deviennent une commande. Le comptage des vues démarre à la mise en service de cette page : les chiffres se remplissent au fil des visites.</div>

<div class="ui-card rise">
    <div class="ui-card-head">Détail par produit<small>trié par nombre de vues</small></div>
    <div class="table-responsive"><table class="table table-ui table-stack">
        <thead><tr><th>Produit</th><th>Vues</th><th>Commandes</th><th>Qté vendue</th><th>Chiffre d'affaires</th><th>Conversion</th></tr></thead>
        <tbody>
        @forelse($rows as $r)
            <tr>
                <td><div class="d-flex align-items-center gap-3"><img class="thumb" src="{{ $r->product->thumb_url }}" alt=""><div class="min-w-0"><div class="fw-bold text-break">{{ $r->product->name }}</div><small class="text-muted">{{ $r->product->category?->name ?? 'Sans catégorie' }}</small></div></div></td>
                <td class="fw-bold">{{ number_format($r->views, 0, ',', ' ') }}</td>
                <td>{{ $r->orders }}</td>
                <td>{{ $r->qty }}</td>
                <td class="fw-bold">{{ \App\Support\Stats::money($r->revenue) }}</td>
                <td>@if($r->conversion === null)<span class="text-muted">—</span>@else<span class="pill {{ $r->conversion >= 5 ? 'pill-ok' : ($r->conversion >= 1 ? 'pill-warn' : 'pill-off') }}">{{ str_replace('.', ',', (string) $r->conversion) }} %</span>@endif</td>
            </tr>
        @empty
            <tr><td colspan="6"><x-empty-state icon="bar-chart" title="Pas encore de produits" text="Ajoutez des produits pour suivre leurs statistiques." /></td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>
@endsection
