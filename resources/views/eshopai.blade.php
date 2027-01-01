@php
    $role = auth()->user()?->role;
    $pro  = in_array($role, ['vendeur', 'livreur', 'admin'], true);
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ \App\Support\Bot::name() }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    @foreach($pro ? ['components', 'dashboard', 'theme', 'certification'] : ['components', 'storefront', 'theme', 'certification'] as $css)
        <link href="{{ asset("css/$css.css") }}?v={{ @filemtime(public_path("css/$css.css")) }}" rel="stylesheet">
    @endforeach
    <script>try{var t=localStorage.getItem('{{ $pro ? 'theme-'.$role : 'theme' }}')||'clair';document.documentElement.dataset.theme=t;document.documentElement.dataset.bsTheme=t==='nuit'?'dark':'light'}catch(e){}</script>
</head>
<body class="bot-page {{ $pro ? 'dash theme-'.$role : 'store' }}">
    @include('partials.chatbot', ['botPage' => true])
    @include('partials.smart')
</body>
</html>
