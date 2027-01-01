{{-- Menu latéral (tiroir sur mobile) : admin, vendeur et client --}}
    <aside class="side">
        <a href="{{ route($authUser->dashboardRoute()) }}" class="side-brand">
            <span class="brand-mark"><i class="bi bi-{{ ['admin' => 'shield-lock-fill', 'vendeur' => 'shop-window'][$theme] ?? 'house-heart-fill' }}"></i></span>
            <span><b>E-Shop SN</b><small>{{ $subtitles[$theme] }}</small></span>
        </a>
        <nav class="side-nav">
            <div class="side-label">Navigation</div>
            @foreach($navItems as [$label, $icon, $route, $match, $badge])
                <a href="{{ route($route) }}" title="{{ $label }}" class="{{ request()->routeIs($match) ? 'active' : '' }}">
                    <i class="bi bi-{{ $icon }}"></i><span class="lbl">{{ $label }}</span>
                    @if($badge)<span class="nav-badge">{{ $badge }}</span>@endif
                </a>
            @endforeach
            @unless($theme === 'admin')
                <div class="side-label">Boutique</div>
                @if($theme === 'client')
                    <a href="{{ route('shop.index') }}" title="Continuer mes achats"><i class="bi bi-grid"></i><span class="lbl">Continuer mes achats</span></a>
                @else
                    <a href="{{ route('home') }}" target="_blank" title="Voir la boutique"><i class="bi bi-box-arrow-up-right"></i><span class="lbl">Voir la boutique</span></a>
                @endif
                @if($theme === 'vendeur')
                    <a href="{{ route('vendeur.products.create') }}" title="Ajouter un produit"><i class="bi bi-plus-circle"></i><span class="lbl">Ajouter un produit</span></a>
                    <a href="{{ $authUser->shop_url }}" target="_blank" title="Ma page boutique"><i class="bi bi-shop"></i><span class="lbl">Ma page boutique</span></a>
                @endif
            @endunless
        </nav>
        <div class="side-foot">
            <a href="{{ route('profile.edit') }}" class="side-user mb-3" title="Mon profil" aria-label="Ouvrir mon profil">
                <x-avatar :user="$authUser" />
                <div class="text-truncate flex-grow-1"><div class="fw-bold text-truncate">{{ $authUser->display_name }}</div><small>{{ $authUser->role_label }} · Mon profil</small></div>
                <i class="bi bi-chevron-right small opacity-75"></i>
            </a>
            <form action="{{ route('logout') }}" method="POST">@csrf
                <button class="btn btn-sm w-100 text-white" style="background:rgba(255,255,255,.12)" data-no-loading><i class="bi bi-box-arrow-left me-1"></i>Déconnexion</button>
            </form>
        </div>
    </aside>
    <div class="side-backdrop"></div>
