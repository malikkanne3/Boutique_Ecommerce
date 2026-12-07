{{-- Menu latéral (tiroir sur mobile) : admin, vendeur et client --}}
    <aside class="side">
        <a href="{{ route($authUser->dashboardRoute()) }}" class="side-brand">
            <span class="brand-mark"><i class="bi bi-{{ ['admin' => 'shield-lock-fill', 'vendeur' => 'shop-window'][$theme] ?? 'house-heart-fill' }}"></i></span>
            <span><b>E-Shop SN</b><small>{{ $subtitles[$theme] }}</small></span>
        </a>
        <nav class="side-nav">
            <div class="side-label">Navigation</div>
            @foreach($navItems as [$label, $icon, $route, $match, $badge])
                <a href="{{ route($route) }}" class="{{ request()->routeIs($match) ? 'active' : '' }}">
                    <i class="bi bi-{{ $icon }}"></i>{{ $label }}
                    @if($badge)<span class="nav-badge">{{ $badge }}</span>@endif
                </a>
            @endforeach
            <div class="side-label">Boutique</div>
            @if($theme === 'client')
                <a href="{{ route('shop.index') }}"><i class="bi bi-grid"></i>Continuer mes achats</a>
            @else
                <a href="{{ route('home') }}" target="_blank"><i class="bi bi-box-arrow-up-right"></i>Voir la boutique</a>
            @endif
            @if($theme === 'vendeur')
                <a href="{{ route('vendeur.products.create') }}"><i class="bi bi-plus-circle"></i>Ajouter un produit</a>
            @endif
        </nav>
        <div class="side-foot">
            <div class="side-user mb-3">
                <x-avatar :user="$authUser" />
                <div class="text-truncate"><div class="fw-bold text-truncate">{{ $authUser->display_name }}</div><small>{{ $authUser->role_label }}</small></div>
            </div>
            <form action="{{ route('logout') }}" method="POST">@csrf
                <button class="btn btn-sm w-100 text-white" style="background:rgba(255,255,255,.12)" data-no-loading><i class="bi bi-box-arrow-left me-1"></i>Déconnexion</button>
            </form>
        </div>
    </aside>
    <div class="side-backdrop"></div>
