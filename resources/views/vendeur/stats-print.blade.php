<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Statistiques — {{ $seller->display_name }}</title>
<style>
    * { box-sizing: border-box; }
    body { font-family: system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif; color: #1d1437; margin: 0; background: #f4f0ff; }
    .toolbar { display: flex; gap: .6rem; justify-content: flex-end; padding: .8rem 1rem; flex-wrap: wrap; }
    .toolbar button, .toolbar a { border: 0; border-radius: 10px; padding: .6rem 1rem; font: inherit; font-weight: 700; background: #7c3aed; color: #fff; text-decoration: none; cursor: pointer; }
    .sheet { max-width: 900px; margin: 0 auto 2rem; background: #fff; padding: 2rem; border-radius: 16px; }
    h1 { margin: 0 0 .2rem; font-size: 1.5rem; } .muted { color: #6c6590; font-size: .9rem; }
    .kpi { display: flex; gap: 1rem; flex-wrap: wrap; margin: 1.2rem 0; } .kpi div { flex: 1 1 150px; border: 1px solid #e6ddfb; border-radius: 12px; padding: .8rem 1rem; } .kpi b { display: block; font-size: 1.25rem; color: #7c3aed; }
    .tbl { overflow-x: auto; } table { width: 100%; border-collapse: collapse; font-size: .88rem; } th, td { padding: .55rem .5rem; border-bottom: 1px solid #efe8ff; text-align: right; } th:first-child, td:first-child { text-align: left; } th { font-size: .72rem; text-transform: uppercase; letter-spacing: .05em; color: #6c6590; }
    tfoot td { font-weight: 800; border-top: 2px solid #1d1437; }
    @media print { body { background: #fff; } .toolbar { display: none; } .sheet { box-shadow: none; padding: 0; } }
</style>
</head>
<body>
<div class="toolbar"><a href="{{ route('vendeur.stats', ['days' => $days]) }}">← Retour</a><button onclick="window.print()">Imprimer / Enregistrer en PDF</button></div>
<div class="sheet">
    <h1>Statistiques de {{ $seller->display_name }}</h1>
    <div class="muted">Période : {{ $since->format('d/m/Y') }} au {{ now()->format('d/m/Y') }} ({{ $days }} jours) · édité le {{ now()->format('d/m/Y à H:i') }}</div>
    <div class="kpi">
        <div>Vues<b>{{ number_format($totals['views'], 0, ',', ' ') }}</b></div>
        <div>Commandes<b>{{ $totals['orders'] }}</b></div>
        <div>Chiffre d'affaires<b>{{ \App\Support\Stats::money($totals['revenue']) }}</b></div>
        <div>Conversion<b>{{ $totals['conversion'] !== null ? str_replace('.', ',', (string) $totals['conversion']).' %' : '—' }}</b></div>
    </div>
    <div class="tbl"><table>
        <thead><tr><th>Produit</th><th>Vues</th><th>Commandes</th><th>Qté</th><th>Chiffre d'affaires</th><th>Conv.</th></tr></thead>
        <tbody>
        @foreach($rows as $r)
            <tr><td>{{ $r->product->name }}</td><td>{{ $r->views }}</td><td>{{ $r->orders }}</td><td>{{ $r->qty }}</td><td>{{ \App\Support\Stats::money($r->revenue) }}</td><td>{{ $r->conversion !== null ? str_replace('.', ',', (string) $r->conversion).' %' : '—' }}</td></tr>
        @endforeach
        </tbody>
        <tfoot><tr><td>Total</td><td>{{ $totals['views'] }}</td><td>{{ $totals['orders'] }}</td><td>{{ $totals['qty'] }}</td><td>{{ \App\Support\Stats::money($totals['revenue']) }}</td><td>{{ $totals['conversion'] !== null ? str_replace('.', ',', (string) $totals['conversion']).' %' : '—' }}</td></tr></tfoot>
    </table></div>
</div>
</body>
</html>
