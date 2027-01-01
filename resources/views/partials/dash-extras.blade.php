{{-- Bloc commun en bas des tableaux de bord : chronologie des notifications + annonces --}}
@php
    $exUser = auth()->user();
    $exNotifs = \App\Models\Notification::with('actor')->where('user_id', $exUser->id)->latest()->take(6)->get();
    $exAnn = $exUser->isAdmin() ? collect() : \App\Models\Announcement::whereIn('audience', ['all', $exUser->isVendeur() ? 'vendeur' : ($exUser->isLivreur() ? 'livreur' : 'client')])->latest()->take(3)->get();
@endphp
@include('partials.push-card', ['mode' => 'compact'])
<div class="row g-4 mt-1">
    <div class="col-lg-{{ $exUser->isAdmin() ? '12' : '7' }}">
        <div class="panel rise">
            <div class="panel-head"><h3 class="panel-title"><i class="bi bi-activity"></i>Activité récente</h3><a href="{{ route('notifications.index') }}" class="small fw-bold">Tout voir</a></div>
            <div class="tl">
                @forelse($exNotifs as $n)
                    <a href="{{ $n->link ?: route('notifications.index') }}" class="tl-item text-reset">
                        <span class="tl-dot">@if($n->actor && $n->actor->photo_url)<img src="{{ $n->actor->photo_url }}" alt="">@elseif($n->actor){{ $n->actor->initial }}@else<i class="bi bi-{{ $n->icon }}"></i>@endif</span>
                        <span class="tl-body"><b>{{ $n->title }}</b><span>{{ \Illuminate\Support\Str::limit($n->body, 110) }}</span><small><i class="bi bi-clock me-1"></i>{{ $n->created_at->diffForHumans() }}@if(! $n->is_read) · <b class="d-inline text-accent">nouveau</b>@endif</small></span>
                    </a>
                @empty
                    <div class="empty-mini"><i class="bi bi-bell-slash"></i>Votre activité s'affichera ici.</div>
                @endforelse
            </div>
        </div>
    </div>
    @unless($exUser->isAdmin())
        <div class="col-lg-5">
            <div class="panel rise">
                <div class="panel-head"><h3 class="panel-title"><i class="bi bi-megaphone"></i>Annonces</h3><a href="{{ route('announcements.index') }}" class="small fw-bold">Tout voir</a></div>
                <div class="px-3 pb-3">
                    @forelse($exAnn as $a)
                        <div class="p-3 mb-2 rounded-4" style="background:var(--surface-2)"><div class="fw-bold small">{{ $a->title }}</div><div class="small text-muted">{{ \Illuminate\Support\Str::limit($a->body, 110) }}</div><div class="small text-muted mt-1">{{ $a->created_at->diffForHumans() }}</div></div>
                    @empty
                        <div class="empty-mini"><i class="bi bi-megaphone"></i>Aucune annonce pour le moment.</div>
                    @endforelse
                </div>
            </div>
        </div>
    @endunless
</div>
