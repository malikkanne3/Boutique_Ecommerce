@extends('layouts.dashboard')
@section('title', 'Aperçu de l\'import')

@section('content')
<x-page-head title="Aperçu de l'import" :subtitle="$filename">
    <x-slot:actions><a href="{{ route('vendeur.import.index') }}" class="btn btn-ghost"><i class="bi bi-arrow-left me-1"></i>Changer de fichier</a></x-slot:actions>
</x-page-head>

<div class="imp-stats rise">
    <div class="ok"><b>{{ $res['valid'] }}</b><span>prêt(s) à importer</span></div>
    <div class="bad"><b>{{ $res['invalid'] }}</b><span>avec erreur (ignoré)</span></div>
    <div class="dup"><b>{{ $res['duplicates'] }}</b><span>doublon(s)</span></div>
</div>
@if($res['truncated'])<div class="alert alert-warning small"><i class="bi bi-exclamation-triangle me-1"></i>Seules les {{ \App\Services\ProductImporter::MAX_ROWS }} premières lignes sont prises en compte. Importez le reste dans un second fichier.</div>@endif

<div class="ui-card rise mb-3"><div class="table-responsive">
    <table class="table align-middle mb-0 imp-table">
        <thead><tr><th>Ligne</th><th>Produit</th><th>Catégorie</th><th class="text-end">Prix</th><th>Qté</th><th>Variantes</th><th>État</th></tr></thead>
        <tbody>
            @foreach(array_slice($res['rows'], 0, 300) as $r)
                @php $d = $r['data']; $bad = ! empty($r['errors']); @endphp
                <tr class="{{ $bad ? 'imp-bad' : ($r['duplicate'] ? 'imp-dup' : '') }}">
                    <td class="text-muted">{{ $r['line'] }}</td>
                    <td class="fw-bold" style="overflow-wrap:anywhere">{{ $d['name'] ?: '—' }}</td>
                    <td>{{ $d['category'] ?: '—' }}</td>
                    <td class="text-end text-nowrap">{{ $d['price'] !== null ? number_format($d['price'], 0, ',', ' ') . ' FCFA' : '—' }}</td>
                    <td>{{ $d['stock_qty'] === null ? '∞' : $d['stock_qty'] }}</td>
                    <td class="small text-muted">{{ trim(implode(', ', $d['sizes']) . ($d['sizes'] && $d['colors'] ? ' · ' : '') . implode(', ', $d['colors'])) ?: '—' }}</td>
                    <td>
                        @if($bad)<span class="pill pill-bad"><i class="bi bi-x-circle"></i>Erreur</span><div class="small text-danger mt-1">{{ implode(' · ', $r['errors']) }}</div>
                        @elseif($r['duplicate'])<span class="pill pill-warn"><i class="bi bi-copy"></i>Doublon</span>
                        @else<span class="pill pill-ok"><i class="bi bi-check-circle"></i>OK</span>@endif
                        @foreach($r['warnings'] as $w)<div class="small text-warning-emphasis mt-1">⚠ {{ $w }}</div>@endforeach
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div></div>
@if(count($res['rows']) > 300)<p class="small text-muted text-center">… et {{ count($res['rows']) - 300 }} autres lignes (toutes seront traitées).</p>@endif

@if($res['valid'] > 0)
    <form action="{{ route('vendeur.import.confirm') }}" method="POST" class="ui-card rise"><div class="ui-card-body">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div class="form-check form-switch mb-2"><input class="form-check-input" type="checkbox" role="switch" name="publish" value="1" id="imp-pub" checked><label class="form-check-label fw-bold" for="imp-pub">Publier tout de suite</label>
            <div class="small text-muted">Désactivé : les produits sont créés « masqués » pour que vous ajoutiez d'abord leurs photos.</div></div>
        @if($res['duplicates'])<div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="duplicates" value="1" id="imp-dup"><label class="form-check-label" for="imp-dup">Importer aussi les {{ $res['duplicates'] }} doublon(s)</label></div>@endif
        <button class="btn btn-primary btn-lg w-100"><i class="bi bi-box-arrow-in-down me-1"></i>Importer {{ $res['valid'] - ($res['duplicates'] ?: 0) }}+ produit(s)</button>
        <div class="form-text text-center mt-2">Les lignes en erreur sont ignorées. Vous pourrez modifier chaque produit ensuite.</div>
    </div></form>
@else
    <div class="alert alert-danger"><i class="bi bi-x-octagon me-1"></i>Aucune ligne valide. Corrigez le fichier puis renvoyez-le.</div>
@endif
@endsection
