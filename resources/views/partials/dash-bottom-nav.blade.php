{{-- Barre du bas (mobile / tablette) : les accès les plus utilisés + le menu complet --}}
@php
    $bottomKeys = [
        'admin'   => ['admin.dashboard', 'admin.orders.*', 'admin.products.*', 'admin.users.*'],
        'vendeur' => ['vendeur.dashboard', 'vendeur.products.*', 'vendeur.orders.*', 'messages.*'],
        'client'  => ['client.dashboard', 'cart.*', 'orders.*', 'messages.*'],
    ][$theme] ?? [];
    $shortLabels = ['Tableau de bord' => 'Accueil', 'Mes produits' => 'Produits', 'Utilisateurs' => 'Comptes', 'Mon espace' => 'Accueil', 'Mon panier' => 'Panier', 'Mes commandes' => 'Commandes'];
    $bottomItems = collect($navItems)->filter(fn ($i) => in_array($i[3], $bottomKeys, true));
@endphp
<nav class="bottom-nav" aria-label="Navigation rapide">
    @foreach($bottomItems as [$label, $icon, $route, $match, $badge])
        <a href="{{ route($route) }}" class="{{ request()->routeIs($match) ? 'active' : '' }}"><i class="bi bi-{{ $icon }}"></i>{{ $shortLabels[$label] ?? $label }}@if($badge)<span class="nav-badge">{{ $badge }}</span>@endif</a>
    @endforeach
    <button type="button" data-sidebar-toggle aria-label="Ouvrir le menu complet"><i class="bi bi-grid"></i>Menu</button>
</nav>
