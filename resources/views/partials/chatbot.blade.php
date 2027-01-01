@if(! ($botPage ?? false))
<div class="bot" translate="no"><a class="bot-open" href="{{ route('eshopai') }}" aria-label="Ouvrir {{ \App\Support\Bot::name() }}"><img src="{{ \App\Support\Bot::icon() }}" alt="" width="58" height="58"></a></div>
<script>document.addEventListener('click', e => { if (e.target.closest('[data-bot]')) location.href = @json(route('eshopai')); });</script>
@else
<div class="bot" translate="no">
    <section class="bot-box" aria-label="Assistant">
        <header><span><img src="{{ \App\Support\Bot::icon() }}" alt="" width="30" height="30"> {{ \App\Support\Bot::name() }}</span> <button type="button" class="bw-reset ms-auto" aria-label="Nouvelle discussion"><i class="bi bi-arrow-clockwise"></i></button> <a class="bot-x text-decoration-none" href="{{ url()->previous() === url()->current() ? url('/') : url()->previous() }}" aria-label="Retour">×</a></header>
        <div class="bot-log" aria-live="polite">@php $home = app(\App\Services\ChatbotService::class)->home(auth()->user()); @endphp
            <div class="bw">
                <div class="bw-hero">
                    <img class="orb" src="{{ \App\Support\Bot::icon() }}" alt="" width="130" height="130">
                    <h1>Bonjour {{ $home['name'] }} 👋</h1>
                    <span>Je suis {{ \App\Support\Bot::name() }}. Touchez un sujet ou écrivez votre question.</span>
                </div>
                <div class="bw-cards">
                    @foreach($home['cards'] as $c)
                        <button type="button" data-ask="{{ $c['ask'] }}"><i class="bi bi-{{ $c['icon'] }}"></i><b>{{ $c['value'] }}</b><small>{{ $c['label'] }}</small></button>
                    @endforeach
                </div>
                @foreach($home['groups'] as [$icon, $title, $topics])
                    <details class="bw-group" @if($loop->first) open @endif>
                        <summary><i class="bi bi-{{ $icon }}"></i> {{ $title }} <i class="bi bi-chevron-down ms-auto"></i></summary>
                        @foreach($topics as $topic)<button type="button" data-ask="{{ $topic }}">{{ $topic }}<i class="bi bi-arrow-right-short"></i></button>@endforeach
                    </details>
                @endforeach
            </div></div>
        <div class="bw-chips">@foreach($home['groups'] as [$icon, $title, $topics])<button type="button" data-ask="{{ $topics[0] }}"><i class="bi bi-{{ $icon }}"></i> {{ $topics[0] }}</button>@endforeach</div>
        <form><input maxlength="200" placeholder="Votre question…" aria-label="Votre question"><button aria-label="Envoyer"><i class="bi bi-send"></i></button></form>
    </section>
</div>
<script>
(() => {
    const q = s => document.querySelector('.bot ' + s), log = q('.bot-log'), token = @json(csrf_token());
    const el = (tag, text, cls) => { const n = document.createElement(tag); n.textContent = text; if (cls) n.className = cls; return n; };
    const add = n => { log.append(n); log.scrollTop = log.scrollHeight; return n; };
    let busy = false;
    function support() {
        const box = add(el('div', '', 'sup')), area = document.createElement('textarea');
        let subject = 'Autre problème';
        ['Connexion ou compte', 'Commande ou panier', 'Paiement', 'Page qui ne s’affiche pas', 'Notifications', 'Autre problème'].forEach(t => { const b = el('button', t); b.type = 'button'; b.onclick = () => { subject = t; box.querySelectorAll('button').forEach(x => x.classList.toggle('on', x === b)); area.focus(); }; box.append(b); });
        area.placeholder = 'Décrivez le problème…'; area.maxLength = 1000;
        const send = el('button', 'Envoyer au support', 'bot-go border-0'); send.type = 'button';
        send.onclick = async () => {
            send.disabled = true;
            const s = document.querySelector('script[data-support]');
            const r = await fetch(s.dataset.support, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': s.dataset.token }, body: JSON.stringify({ subject, message: area.value.trim() || subject }) }).catch(() => null);
            if (r && r.ok) { box.remove(); add(el('p', 'C’est envoyé. L’administrateur a été prévenu.')); } else { send.disabled = false; add(el('p', 'L’envoi a échoué. Réessayez dans quelques minutes.')); }
        };
        box.append(area, send); log.scrollTop = log.scrollHeight;
    }
    async function ask(text) {
        if (busy) return; busy = true;
        add(el('p', text, 'me'));
        const wait = add(el('p', '', 'typing')); wait.innerHTML = '<i></i><i></i><i></i>';
        try {
            const r = await fetch(@json(route('eshopai.message')), { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': token }, body: JSON.stringify({ message: text }) });
            if (!r.ok) throw r.status;
            const d = await r.json(); wait.className = ''; wait.textContent = d.text;
            if (d.support) support();
            d.links.forEach(l => { const a = el('a', '', 'bot-go'); a.href = l.url; a.append(el('span', l.label), el('i', '', 'bi bi-arrow-right')); add(a); });
            if (d.suggestions.length) { const box = el('div', '', 'bot-opts'); d.suggestions.forEach(s => { const b = el('button', s); b.type = 'button'; b.onclick = () => ask(s); box.append(b); }); add(box); }
            log.scrollTop = wait.offsetTop - log.offsetTop - 60;
        } catch (e) {
            wait.className = ''; wait.textContent = e === 429 ? 'Trop de messages : patientez une minute.' : e === 419 ? 'Votre session a expiré : rechargez la page.' : 'Je n’arrive pas à répondre pour le moment. Réessayez.';
        }
        busy = false;
    }
    document.querySelectorAll('.bot [data-ask]').forEach(b => b.onclick = () => ask(b.dataset.ask));
    q('.bw-reset').onclick = () => location.reload();
    q('form').onsubmit = e => { e.preventDefault(); const i = q('input'); if (i.value.trim() && !busy) { ask(i.value.trim()); i.value = ''; } };
})();
</script>
@endif
