{{-- Palette de commandes (Ctrl+K) : $cmdItems = [[label, icône, url], …] --}}
@php
    $cmdExtras = [];
    if ($authUser->isVendeur()) { $cmdExtras = [['Ajouter un produit', 'plus-circle', route('vendeur.products.create')], ['Voir ma page boutique', 'shop', $authUser->shop_url]]; }
    elseif ($authUser->isAdmin()) { $cmdExtras = [['Créer un compte', 'person-plus', route('admin.users.create')], ['Envoyer une annonce', 'megaphone', route('admin.announcements.index')], ['Valider les vendeurs', 'person-check', route('admin.users.index', ['status' => 'pending'])]]; }
    elseif ($authUser->isClient()) { $cmdExtras = [['Parcourir la boutique', 'bag', route('shop.index')], ['Voir mon panier', 'cart3', route('cart.index')]]; }
@endphp
<div class="cmd" id="cmd" role="dialog" aria-modal="true" aria-label="Recherche rapide">
    <div class="cmd-box">
        <div class="cmd-input"><i class="bi bi-search"></i><input type="text" placeholder="Rechercher une page ou une action…" autocomplete="off" aria-label="Rechercher"><kbd>Échap</kbd></div>
        <div class="cmd-list">
            <div class="cmd-label">Navigation</div>
            @foreach($cmdItems as [$label, $icon, $url])<a class="cmd-item" href="{{ $url }}" data-label="{{ $label }}"><i class="bi bi-{{ $icon }}"></i>{{ $label }}</a>@endforeach
            @if(count($cmdExtras))
                <div class="cmd-label">Actions rapides</div>
                @foreach($cmdExtras as [$label, $icon, $url])<a class="cmd-item" href="{{ $url }}" data-label="{{ $label }}"><i class="bi bi-{{ $icon }}"></i>{{ $label }}</a>@endforeach
            @endif
            @if($authUser->isClient())
                <a class="cmd-item" href="#" data-shop-search data-base="{{ route('shop.index') }}?search=" hidden><i class="bi bi-bag-heart"></i><span>Rechercher dans la boutique</span></a>
            @endif
        </div>
        <div class="cmd-foot"><span><kbd>↑</kbd> <kbd>↓</kbd> naviguer</span><span><kbd>↵</kbd> ouvrir</span><span><kbd>Échap</kbd> fermer</span></div>
    </div>
</div>
