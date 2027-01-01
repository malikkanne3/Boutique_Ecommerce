@php
    $authUser = auth()->user();
    $theme    = $authUser->isAdmin() ? 'admin' : ($authUser->isVendeur() ? 'vendeur' : ($authUser->isLivreur() ? 'livreur' : 'client'));
    $mode     = in_array($theme, ['admin', 'vendeur']) ? 'sidebar' : ($theme === 'livreur' ? 'appnav' : 'topnav');
    $navItems = \App\Support\Nav::items($authUser);
    $unread   = $authUser->unreadNotificationsCount();
    $subtitles = ['admin' => 'Administration', 'vendeur' => 'Espace vendeur', 'livreur' => 'Espace livreur', 'client' => 'Mon espace'];
    $recentNotifs = $mode !== 'appnav' ? \App\Models\Notification::with('actor')->where('user_id', $authUser->id)->latest()->take(5)->get() : collect();
    $cmdItems = collect($navItems)->map(fn ($i) => [$i[0], $i[1], route($i[2])])->all();
@endphp
<!DOCTYPE html>
<html lang="fr" data-space="{{ $theme }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Tableau de bord') — E-Shop SN</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/favicon.svg') }}">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="{{ asset('css/components.css') }}?v={{ @filemtime(public_path('css/components.css')) }}" rel="stylesheet">
    <link href="{{ asset('css/dashboard.css') }}?v={{ @filemtime(public_path('css/dashboard.css')) }}" rel="stylesheet">
    @include('partials.pwa-head', ['pwaTheme' => ['admin' => '#0d1427', 'vendeur' => '#065f46', 'livreur' => '#ea580c', 'client' => '#7c3aed'][$theme] ?? '#7c3aed'])
    @stack('styles')
    @php $pro = in_array(auth()->user()?->role, ['vendeur', 'livreur', 'admin']); @endphp
    <script>try{Object.assign(document.documentElement.dataset,{key:'{{ $pro ? 'theme-'.auth()->user()->role : 'theme' }}',alt:'{{ $pro ? 'alt' : 'nuit' }}'});document.documentElement.dataset.theme=localStorage.getItem(document.documentElement.dataset.key)||'clair';document.documentElement.dataset.bsTheme=(document.documentElement.dataset.theme==='nuit'||('{{ $theme }}'==='admin'&&document.documentElement.dataset.theme==='alt'))?'dark':'light'}catch(e){}</script>
    <link href="{{ asset('css/theme.css') }}?v={{ @filemtime(public_path('css/theme.css')) }}" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet">
@if($theme === 'client')
    <link href="{{ asset('css/fx.css') }}?v={{ @filemtime(public_path('css/fx.css')) }}" rel="stylesheet">
@endif
    <link href="{{ asset('css/certification.css') }}?v={{ @filemtime(public_path('css/certification.css')) }}" rel="stylesheet">
    <link href="{{ asset('css/glass.css') }}?v={{ @filemtime(public_path('css/glass.css')) }}" rel="stylesheet">
    <link href="{{ asset('css/pages.css') }}?v={{ @filemtime(public_path('css/pages.css')) }}" rel="stylesheet">
</head>
<body class="dash theme-{{ $theme }} layout-{{ $mode }} {{ request()->routeIs('*.dashboard') ? 'is-home' : '' }}">

@include('partials.flash')

@if($mode === 'sidebar')
    {{-- ================= SIDEBAR : admin & vendeur ================= --}}
    @include('partials.dash-sidebar')

    <div class="main">
        <header class="topbar">
            <button class="icon-btn menu-toggle" data-sidebar-toggle aria-label="Menu"><i class="bi bi-list"></i></button>
            <button class="icon-btn side-toggle" data-side-toggle title="Réduire / agrandir le menu" aria-label="Réduire le menu"><i class="bi bi-layout-sidebar-inset"></i></button>
            <div class="me-auto min-w-0">
                <h1>@yield('title', 'Tableau de bord')</h1>
                <div class="crumbs"><a href="{{ route($authUser->dashboardRoute()) }}">{{ $subtitles[$theme] }}</a>@hasSection('crumb') · @yield('crumb')@endif</div>
            </div>
            <button type="button" class="cmd-trigger" data-cmd-open><i class="bi bi-search"></i>Rechercher… <kbd>Ctrl K</kbd></button>
            <span class="chip-date"><i class="bi bi-calendar3"></i>{{ \App\Support\Stats::today() }}</span>
            @include('partials.lang-picker')
            <button type="button" class="icon-btn" data-theme-toggle></button>
            <button type="button" class="icon-btn d-md-none" data-cmd-open aria-label="Rechercher"><i class="bi bi-search"></i></button>
            @unless($authUser->isAdmin())
                <a href="{{ route('messages.index') }}" class="icon-btn" title="Messages"><i class="bi bi-chat-dots"></i>
                    @if($authUser->unreadMessagesCount())<span class="dot">{{ $authUser->unreadMessagesCount() }}</span>@endif</a>
            @endunless
            @include('partials.notif-menu')
            @include('partials.user-menu')
        </header>
        <main class="page">@yield('content')</main>
    </div>

    @include('partials.dash-bottom-nav')

@elseif($mode === 'appnav')
    {{-- ================= APP MOBILE : livreur ================= --}}
    <header class="appbar">
        <div class="appbar-in">
            <span class="brand-mark"><i class="bi bi-truck"></i></span>
            <div class="me-auto lh-sm">
                <div class="fw-bold">Salut {{ \Illuminate\Support\Str::before($authUser->name, ' ') }} 👋</div>
                <small class="d-flex align-items-center gap-1" style="opacity:.95"><span class="status-dot {{ $authUser->is_available ? 'on' : 'off' }}"></span>{{ $authUser->is_available ? 'Disponible' : 'Indisponible' }} · @yield('title', 'Missions')</small>
            </div>
            <nav class="tabs">
                @foreach($navItems as [$label, $icon, $route, $match, $badge])
                    <a href="{{ route($route) }}" class="{{ request()->routeIs($match) ? 'active' : '' }}"><i class="bi bi-{{ $icon }}"></i>{{ $label }}@if($badge)<span class="nav-badge">{{ $badge }}</span>@endif</a>
                @endforeach
            </nav>
            @include('partials.lang-picker')
            <button type="button" class="icon-btn" data-theme-toggle></button>
            <a href="{{ route('notifications.index') }}" class="icon-btn"><i class="bi bi-bell"></i>@if($unread)<span class="dot">{{ $unread }}</span>@endif</a>
            <form action="{{ route('logout') }}" method="POST">@csrf<button class="icon-btn" title="Déconnexion" data-no-loading><i class="bi bi-power"></i></button></form>
        </div>
    </header>
    <main class="page">@yield('content')</main>
    @if($theme === 'livreur')
    <nav class="gs gs-pro" aria-label="Menu latéral">
        @foreach($navItems as [$label, $icon, $route, $match, $badge])<a href="{{ route($route) }}" class="{{ request()->routeIs($match) ? 'on' : '' }}" title="{{ $label }}"><i class="bi bi-{{ $icon }}"></i><span>{{ $label }}</span></a>@endforeach
    </nav>
    @endif
    <nav class="bottom-nav">
        @foreach($navItems as [$label, $icon, $route, $match, $badge])
            <a href="{{ route($route) }}" class="{{ request()->routeIs($match) ? 'active' : '' }}"><i class="bi bi-{{ $icon }}"></i>{{ $label }}@if($badge)<span class="nav-badge">{{ $badge }}</span>@endif</a>
        @endforeach
        @if(true)<button type="button" data-bot aria-label="Ouvrir {{ \App\Support\Bot::name() }}" class="bot-tab"><img src="{{ \App\Support\Bot::icon() }}" alt="" width="24" height="24"><span>{{ \App\Support\Bot::name() }}</span></button>@endif
    </nav>

@else
    {{-- ================= TOP NAV : client (ordinateur) + menu identique aux autres espaces sur mobile ================= --}}
    @include('partials.dash-sidebar')

    <header class="topnav">
        <div class="topnav-in">
            <button class="icon-btn menu-toggle" data-sidebar-toggle aria-label="Menu"><i class="bi bi-list"></i></button>
            <a href="{{ route('home') }}" class="d-flex align-items-center gap-2">
                <img src="{{ asset('images/logo.svg') }}" alt="E-Shop SN" class="d-none d-sm-block" style="height:36px;width:auto"><img src="{{ asset('images/logo-icon.svg') }}" alt="E-Shop SN" class="d-sm-none" style="height:38px;width:auto">
            </a>
            <nav class="tabs">
                @foreach($navItems as [$label, $icon, $route, $match, $badge])
                    <a href="{{ route($route) }}" class="{{ request()->routeIs($match) ? 'active' : '' }}"><i class="bi bi-{{ $icon }}"></i>{{ $label }}@if($badge)<span class="nav-badge">{{ $badge }}</span>@endif</a>
                @endforeach
            </nav>
            <span class="bn-spacer"></span>
            <button type="button" class="icon-btn" data-cmd-open aria-label="Rechercher (Ctrl+K)" title="Rechercher (Ctrl+K)"><i class="bi bi-search"></i></button>
            @include('partials.lang-picker')
            <button type="button" class="icon-btn" data-theme-toggle></button>
            <a href="{{ route('cart.index') }}" class="icon-btn" title="Panier"><i class="bi bi-cart3"></i>
                @if(\App\Support\Cart::count())<span class="dot">{{ \App\Support\Cart::count() }}</span>@endif</a>
            @include('partials.notif-menu')
            @include('partials.user-menu')
        </div>
    </header>
    <main class="page">@yield('content')</main>

    @include('partials.dash-bottom-nav')
@endif

@if($mode !== 'appnav')
    @include('partials.command-palette')
@endif

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="{{ asset('js/ui.js') }}?v={{ @filemtime(public_path('js/ui.js')) }}"></script>
<script src="{{ asset('js/phone.js') }}?v={{ @filemtime(public_path('js/phone.js')) }}"></script>
@stack('scripts')
<script src="{{ asset('js/theme.js') }}?v={{ @filemtime(public_path('js/theme.js')) }}"></script>
<script src="{{ asset('js/lang.js') }}?v={{ @filemtime(public_path('js/lang.js')) }}"></script>
@if(in_array(auth()->user()?->role, ['client', 'vendeur', 'livreur', 'admin'], true)) @include('partials.chatbot') @endif
@if($theme === 'client')
<script src="{{ asset('js/fx.js') }}?v={{ @filemtime(public_path('js/fx.js')) }}" defer></script>
@endif
<script src="{{ asset('js/keep.js') }}?v={{ @filemtime(public_path('js/keep.js')) }}"></script>
@auth @include('partials.live') @endauth
@include('partials.smart')
</body>
</html>
