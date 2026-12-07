{{-- Carte d'activation des notifications push. $mode = 'compact' (tableaux de bord : visible seulement si utile) ou 'full' (page Notifications) --}}
@php $pushMode = $mode ?? 'compact'; @endphp
<div class="ui-card mb-3 rise" data-push-card="{{ $pushMode }}" hidden>
    <div class="ui-card-body d-flex flex-wrap align-items-center gap-3">
        <span class="notif-ico flex-shrink-0"><i class="bi bi-bell-fill"></i></span>
        <div class="flex-grow-1" style="min-width:200px"><div class="fw-bold">Notifications sur votre téléphone</div><div class="small text-muted" data-push-msg></div>@if($pushMode === 'full')<a href="{{ route('push.diagnostic') }}" class="small fw-bold">Les notifications ne marchent pas ? Lancer le diagnostic</a>@endif</div>
        <button type="button" class="btn btn-primary btn-sm" data-push-toggle data-no-loading>Activer les notifications</button>
    </div>
</div>
