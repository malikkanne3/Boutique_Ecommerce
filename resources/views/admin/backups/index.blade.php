@extends('layouts.dashboard')
@section('title', 'Sauvegardes')

@section('content')
<x-page-head title="Sauvegardes" subtitle="Protégez vos comptes, commandes et photos contre une perte de données." />

@unless($supported)
    <div class="alert alert-warning rise"><i class="bi bi-exclamation-triangle me-1"></i>Les sauvegardes intégrées fonctionnent avec la base <b>SQLite</b>. Votre application utilise une autre base : utilisez les outils de sauvegarde de votre hébergeur.</div>
@else
    <div class="row g-4 mb-4">
        <div class="col-lg-7">
            <div class="ui-card h-100 rise"><div class="ui-card-body">
                <h6 class="fw-bold mb-2"><i class="bi bi-shield-check text-accent me-2"></i>Sauvegarde automatique</h6>
                <p class="small text-muted mb-2">Une sauvegarde de la base est créée automatiquement <b>au moins une fois par jour</b> (à la première visite de ce tableau de bord) et <b>après les commandes</b> (toutes les 6 h au maximum). On garde les {{ \App\Support\Backup::KEEP_DB }} dernières.</p>
                <p class="mb-0">Dernière sauvegarde :
                    @if($latest)<b>{{ $latest['time']->format('d/m/Y à H:i') }}</b> <span class="text-muted small">({{ $latest['time']->diffForHumans() }})</span>
                    @else<b class="text-danger">aucune</b>@endif</p>
            </div></div>
        </div>
        <div class="col-lg-5">
            <div class="ui-card h-100 rise"><div class="ui-card-body d-grid gap-2">
                <form action="{{ route('admin.backups.store') }}" method="POST" data-no-loading>@csrf<input type="hidden" name="type" value="db">
                    <button class="btn btn-primary w-100"><i class="bi bi-database-down me-1"></i>Sauvegarder maintenant (base de données)</button></form>
                <form action="{{ route('admin.backups.store') }}" method="POST" data-no-loading>@csrf<input type="hidden" name="type" value="full">
                    <button class="btn btn-soft w-100" @disabled(! $zipSupported)><i class="bi bi-file-earmark-zip me-1"></i>Sauvegarde complète (base + photos)</button></form>
                @unless($zipSupported)<small class="text-muted">La sauvegarde avec photos demande l'extension PHP « zip ».</small>@endunless
            </div></div>
        </div>
    </div>

    <div class="alert alert-info d-flex gap-2 align-items-start rise"><i class="bi bi-info-circle fs-5"></i>
        <div><b>Important :</b> ces sauvegardes sont stockées sur le même serveur que le site. Si l'hébergeur efface le disque, elles disparaissent aussi.
        <b>Téléchargez-en régulièrement une copie</b> (par exemple chaque semaine) et gardez-la sur votre téléphone, Google Drive ou un ordinateur.</div></div>

    <div class="ui-card rise">
        <div class="ui-card-head">Sauvegardes disponibles<small>{{ count($backups) }}</small></div>
        <div class="table-responsive"><table class="table table-ui table-stack">
            <thead><tr><th>Fichier</th><th>Type</th><th>Date</th><th>Taille</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
            @forelse($backups as $b)
                <tr>
                    <td class="font-monospace small text-break">{{ $b['name'] }}</td>
                    <td><span class="pill {{ $b['type'] === 'full' ? 'pill-confirmed' : 'pill-off' }}">{{ $b['type'] === 'full' ? 'Base + photos' : 'Base seule' }}</span></td>
                    <td>{{ $b['time']->format('d/m/Y H:i') }}</td>
                    <td>{{ \App\Support\Backup::humanSize($b['size']) }}</td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('admin.backups.download', $b['name']) }}" class="btn btn-soft btn-sm"><i class="bi bi-download me-1"></i>Télécharger</a>
                        <form action="{{ route('admin.backups.destroy', $b['name']) }}" method="POST" class="d-inline" data-confirm="Supprimer cette sauvegarde ?">@csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger" aria-label="Supprimer"><i class="bi bi-trash3"></i></button></form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5"><x-empty-state icon="cloud-arrow-down" title="Aucune sauvegarde" text="Cliquez sur « Sauvegarder maintenant »." /></td></tr>
            @endforelse
            </tbody>
        </table></div>
    </div>

    <div class="ui-card mt-4 rise"><div class="ui-card-body">
        <h6 class="fw-bold"><i class="bi bi-arrow-counterclockwise text-accent me-2"></i>Restaurer une sauvegarde</h6>
        <p class="small text-muted mb-2">La restauration se fait volontairement en ligne de commande, pour éviter toute erreur de manipulation. Une copie de l'état actuel est faite avant. Placez le fichier dans <code>storage/app/backups</code> puis :</p>
        <pre class="small mb-0 p-3 rounded-3" style="background:var(--surface-2);overflow-x:auto">php artisan backup:restore eshop-db-2026-01-31_030000.sqlite
php artisan optimize:clear</pre>
    </div></div>
@endunless
@endsection
