{{-- PWA : application installable (manifeste, couleur de la barre, service worker, invitation à installer) --}}
<link rel="manifest" href="{{ route('pwa.manifest') }}">
<meta name="theme-color" content="{{ $pwaTheme ?? '#7c3aed' }}">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="E-Shop SN">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<meta name="pwa-sw" content="{{ asset('sw.js') }}">
@auth
    @php $pushKey = \App\Support\WebPush::publicKey(); @endphp
    @if($pushKey)
        <meta name="push-key" content="{{ $pushKey }}">
        <meta name="push-csrf" content="{{ csrf_token() }}">
    @else
        <meta name="push-error" content="Le serveur n'a pas pu créer sa clé de sécurité.">
    @endif
@endauth
<script src="{{ asset('js/pwa.js') }}?v={{ @filemtime(public_path('js/pwa.js')) }}" defer></script>
