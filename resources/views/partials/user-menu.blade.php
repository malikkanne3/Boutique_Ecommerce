{{-- Menu du compte : $authUser --}}
<div class="dropdown">
    <button class="user-btn" data-bs-toggle="dropdown" aria-label="Mon compte">
        <x-avatar :user="$authUser" size="sm" />
        <span class="u-info"><span class="u-name d-block">{{ $authUser->display_name }}</span><small>{{ $authUser->role_label }}</small></span>
        <i class="bi bi-chevron-down small"></i>
    </button>
    <ul class="dropdown-menu dropdown-menu-end p-2 shadow-lg" style="min-width:240px;border-radius:16px">
        <li class="px-3 py-2"><div class="fw-bold text-truncate">{{ $authUser->name }}</div><small class="text-muted d-block text-truncate">{{ $authUser->email }}</small></li>
        <li><hr class="dropdown-divider"></li>
        <li><a class="dropdown-item" href="{{ route('profile.edit') }}"><i class="bi bi-person-gear me-2"></i>{{ $authUser->isVendeur() ? 'Ma boutique & profil' : 'Mon profil' }}</a></li>
        @if($authUser->isVendeur())<li><a class="dropdown-item" href="{{ $authUser->shop_url }}" target="_blank"><i class="bi bi-shop me-2"></i>Ma page boutique</a></li>@endif
        @unless($authUser->isAdmin())<li><a class="dropdown-item" href="{{ route('messages.index') }}"><i class="bi bi-chat-dots me-2"></i>Messages</a></li>@endunless
        @unless($authUser->isAdmin())<li><a class="dropdown-item" href="{{ route('home') }}" target="_blank"><i class="bi bi-box-arrow-up-right me-2"></i>Voir la boutique</a></li>@endunless
        <li><hr class="dropdown-divider"></li>
        <li><form action="{{ route('logout') }}" method="POST">@csrf<button class="dropdown-item text-danger" data-no-loading><i class="bi bi-box-arrow-right me-2"></i>Déconnexion</button></form></li>
    </ul>
</div>
