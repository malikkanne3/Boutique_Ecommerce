{{-- Cloche de notifications déroulante : $recentNotifs, $unread --}}
<div class="dropdown">
    <button class="icon-btn" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-label="Notifications" title="Notifications"><i class="bi bi-bell"></i>@if($unread)<span class="dot">{{ $unread > 99 ? '99+' : $unread }}</span>@endif</button>
    <div class="dropdown-menu dropdown-menu-end notif-menu p-0 shadow-lg">
        <div class="nm-head">
            <span>Notifications @if($unread)<span class="pill pill-warn ms-1">{{ $unread }}</span>@endif</span>
            @if($unread)<form action="{{ route('notifications.readAll') }}" method="POST" data-no-loading>@csrf<button>Tout marquer lu</button></form>@endif
        </div>
        @forelse($recentNotifs as $n)
            <form action="{{ route('notifications.read', $n) }}" method="POST" data-no-loading>@csrf
                <button class="nm-item {{ $n->is_read ? '' : 'unread' }}">
                    @if($n->actor)<x-avatar :user="$n->actor" size="sm" />@else<span class="notif-ico" style="width:32px;height:32px;font-size:.95rem"><i class="bi bi-{{ $n->icon }}"></i></span>@endif
                    <span class="nm-text flex-grow-1"><b>{{ $n->title }}</b><span>{{ \Illuminate\Support\Str::limit($n->body, 80) }}</span><small>{{ $n->created_at->diffForHumans() }}</small></span>
                </button>
            </form>
        @empty
            <div class="empty-mini"><i class="bi bi-bell-slash"></i>Rien de nouveau pour l'instant</div>
        @endforelse
        <a href="{{ route('notifications.index') }}" class="nm-foot">Voir toutes les notifications</a>
    </div>
</div>
