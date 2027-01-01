@php $me = rescue(fn () => auth()->user(), null, false); @endphp
<!DOCTYPE html>
<html lang="fr">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Page introuvable</title>
<style>body{font-family:system-ui,sans-serif;display:grid;place-items:center;min-height:100vh;margin:0;padding:1.5rem;text-align:center;background:#f6f4ff;color:#1d1437}main{max-width:460px}h1{font-size:1.6rem}a,button{display:inline-block;margin:.35rem;border:1.5px solid #7c3aed;border-radius:99px;padding:.75rem 1.4rem;font:700 .95rem system-ui,sans-serif;text-decoration:none;cursor:pointer;background:#fff;color:#7c3aed}.go{background:#7c3aed;color:#fff}</style></head>
<body><main>
    <h1>Page introuvable</h1>
    @if($me)
        <p>Vous êtes connecté avec le compte <b>{{ $me->email }}</b>. Cette page n’existe pas pour ce compte.</p>
        <p>Si vous avez ouvert un autre compte dans un autre onglet, il a remplacé le précédent.</p>
        <a class="go" href="{{ $me->dashboardUrl() }}">Aller à mon espace</a>
        <form method="POST" action="{{ route('logout') }}" style="display:inline">@csrf<button type="submit">Changer de compte</button></form>
    @else
        <p>Cette adresse n’existe pas ou n’est plus valable.</p>
        <a class="go" href="{{ url('/') }}">Retour à l’accueil</a>
    @endif
</main></body>
</html>
