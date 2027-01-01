{{-- Formulaire d'affiche + aperçu en direct. $poster, $action, $method --}}
@php
    $themes = \App\Models\Poster::THEMES;
    $cur = old('theme', $poster->theme ?: 'custom');
    $themesJs = collect($themes)->map(fn ($t) => ['p1' => $t[1], 'p2' => $t[2], 'pc' => $t[3], 'deco' => $t[4], 'title' => $t[5], 'sub' => $t[6], 'badge' => $t[7]])->all();
    $dt = fn ($v) => $v ? \Carbon\Carbon::parse($v)->format('Y-m-d\TH:i') : '';
@endphp
<div class="row g-4">
    <div class="col-lg-5">
        <form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="ui-card rise" id="poster-form">
            @csrf @if($method !== 'POST') @method($method) @endif
            <div class="ui-card-body">
                <label class="form-label fw-bold">Modèle (thème)</label>
                <div class="pt-grid mb-3" id="pt-grid">
                    @foreach($themes as $key => $t)
                        <label class="pt-opt"><input type="radio" name="theme" value="{{ $key }}" @checked($cur === $key)>
                            <span style="background:linear-gradient(120deg,{{ $t[1] }},{{ $t[2] }})"><i>{{ $t[4][0] }}</i></span><b>{{ $t[0] }}</b></label>
                    @endforeach
                </div>
                @error('theme')<div class="text-danger small mb-2">{{ $message }}</div>@enderror
                <button type="button" class="btn btn-soft btn-sm mb-3" id="pt-suggest"><i class="bi bi-magic me-1"></i>Utiliser les textes suggérés du modèle</button>

                <div class="mb-3"><label class="form-label fw-bold" for="f-title">Titre</label>
                    <input id="f-title" type="text" name="title" value="{{ old('title', $poster->title) }}" maxlength="120" class="form-control @error('title') is-invalid @enderror" required>
                    @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                <div class="mb-3"><label class="form-label fw-bold" for="f-sub">Accroche <small class="text-muted fw-normal">(facultatif)</small></label>
                    <input id="f-sub" type="text" name="subtitle" value="{{ old('subtitle', $poster->subtitle) }}" maxlength="255" class="form-control"></div>
                <div class="row g-2 mb-3">
                    <div class="col-sm-6"><label class="form-label fw-bold" for="f-badge">Pastille <small class="text-muted fw-normal">(ex : -30 %)</small></label>
                        <input id="f-badge" type="text" name="badge" value="{{ old('badge', $poster->badge) }}" maxlength="40" class="form-control"></div>
                    <div class="col-sm-6"><label class="form-label fw-bold" for="f-cta">Texte du bouton</label>
                        <input id="f-cta" type="text" name="cta_label" value="{{ old('cta_label', $poster->cta_label) }}" maxlength="40" class="form-control" placeholder="Ex : J'en profite"></div>
                </div>
                <div class="mb-3"><label class="form-label fw-bold" for="f-link">Lien <small class="text-muted fw-normal">(où mène l'affiche)</small></label>
                    <input id="f-link" type="text" name="link_url" value="{{ old('link_url', $poster->link_url) }}" maxlength="500" class="form-control" placeholder="/boutique  ou  /boutique?category=mode  ou  https://…" list="link-suggest">
                    <datalist id="link-suggest"><option value="/boutique"><option value="/boutique?sort=new">@foreach(\App\Models\Category::orderBy('name')->get() as $c)<option value="/boutique?category={{ $c->slug }}">@endforeach</datalist>
                    <div class="form-text">Chemin du site (« /boutique?category=… ») ou adresse complète. Laissez vide pour une affiche sans lien.</div></div>
                <div class="mb-3"><label class="form-label fw-bold" for="f-coupon"><i class="bi bi-ticket-perforated me-1"></i>Code promo à afficher <small class="text-muted fw-normal">(facultatif)</small></label>
                    <select id="f-coupon" name="coupon_code" class="form-select @error('coupon_code') is-invalid @enderror">
                        <option value="">Aucun code</option>
                        @foreach(\App\Support\CartCoupon::available() ? \App\Models\Coupon::orderByDesc('id')->get() : [] as $cp)
                            <option value="{{ $cp->code }}" @selected(old('coupon_code', $poster->coupon_code) === $cp->code)>{{ $cp->code }} — {{ $cp->label }}{{ $cp->status !== 'live' ? ' (' . $cp->status . ')' : '' }}</option>
                        @endforeach
                    </select>
                    @error('coupon_code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <div class="form-text">Le client voit « Code TABASKI26 » (copiable) sur l'affiche. <a href="{{ route('admin.coupons.create') }}">Créer un code</a></div>
                    <div class="form-check form-switch mt-2"><input class="form-check-input" type="checkbox" role="switch" name="show_countdown" value="1" id="f-count" @checked(old('show_countdown', $poster->show_countdown ?? true))><label class="form-check-label" for="f-count">Afficher un compte à rebours jusqu'à la fin</label></div></div>
                <div class="mb-3"><label class="form-label fw-bold" for="f-img">Image de fond <small class="text-muted fw-normal">(facultatif)</small></label>
                    @if($poster->image_url)<div class="mb-2"><img src="{{ $poster->image_url }}" alt="" style="max-height:80px;border-radius:12px;max-width:100%"></div>@endif
                    <input id="f-img" type="file" name="image" accept="image/*" class="form-control form-control-sm @error('image') is-invalid @enderror">
                    @error('image')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    @if($poster->image)<div class="form-check mt-1"><input class="form-check-input" type="checkbox" name="remove_image" value="1" id="rm-img"><label class="form-check-label small" for="rm-img">Retirer l'image</label></div>@endif
                    <div class="form-text">Sans image, l'affiche utilise les couleurs et décors du modèle.</div></div>
                <div class="row g-2 mb-3">
                    <div class="col-sm-6"><label class="form-label fw-bold" for="f-start">Début <small class="text-muted fw-normal">(facultatif)</small></label>
                        <input id="f-start" type="datetime-local" name="starts_at" value="{{ old('starts_at', $dt($poster->starts_at)) }}" class="form-control @error('starts_at') is-invalid @enderror"></div>
                    <div class="col-sm-6"><label class="form-label fw-bold" for="f-end">Fin <small class="text-muted fw-normal">(facultatif)</small></label>
                        <input id="f-end" type="datetime-local" name="ends_at" value="{{ old('ends_at', $dt($poster->ends_at)) }}" class="form-control @error('ends_at') is-invalid @enderror">
                        @error('ends_at')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                </div>
                <div class="row g-2 align-items-end mb-4">
                    <div class="col-6"><label class="form-label fw-bold" for="f-sort">Ordre</label><input id="f-sort" type="number" name="sort" min="0" value="{{ old('sort', $poster->sort) }}" class="form-control" placeholder="Auto"></div>
                    <div class="col-6"><div class="form-check form-switch pb-2"><input class="form-check-input" type="checkbox" role="switch" name="is_active" value="1" id="f-active" @checked(old('is_active', $poster->is_active ?? true))><label class="form-check-label fw-bold" for="f-active">Affiche active</label></div></div>
                </div>
                <button class="btn btn-primary btn-lg w-100"><i class="bi bi-check2-circle me-1"></i>Enregistrer l'affiche</button>
            </div>
        </form>
    </div>

    <div class="col-lg-7">
        <div class="pt-sticky">
            <div class="small text-muted mb-2"><i class="bi bi-eye me-1"></i>Aperçu (tel que vu par les clients sur la page d'accueil)</div>
            <div id="poster-preview">@include('partials.poster', ['poster' => $poster, 'preview' => true])</div>
        </div>
    </div>
</div>

@push('scripts')
<script>
(function () {
    var THEMES = {!! json_encode($themesJs, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!};
    var prev = document.querySelector('#poster-preview .poster'), f = document.getElementById('poster-form');
    var q = function (n) { return f.querySelector('[name=' + n + ']'); };
    function render() {
        var key = (f.querySelector('[name=theme]:checked') || {}).value || 'custom', t = THEMES[key] || THEMES.custom;
        prev.style.setProperty('--p1', t.p1); prev.style.setProperty('--p2', t.p2); prev.style.setProperty('--pc', t.pc);
        prev.querySelector('.poster-deco').innerHTML = t.deco.map(function (e) { return '<i>' + e + '</i>'; }).join('');
        var set = function (sel, v) { var el = prev.querySelector(sel); el.textContent = v; el.hidden = !v; };
        prev.querySelector('.poster-title').textContent = q('title').value || 'Titre de l\u2019affiche';
        set('.poster-sub', q('subtitle').value); set('.poster-badge', q('badge').value);
        var cs = f.querySelector('[name=coupon_code]'), chip = prev.querySelector('.poster-code');
        if (chip) { chip.hidden = !cs.value; chip.querySelector('b').textContent = cs.value; }
        var cnt = prev.querySelector('.poster-count');
        if (cnt) { cnt.hidden = !(f.querySelector('[name=show_countdown]').checked && (q('ends_at').value || cs.value)); }
        var cta = prev.querySelector('.poster-cta'); cta.innerHTML = ''; cta.appendChild(document.createTextNode(q('cta_label').value + ' ')); var ic = document.createElement('i'); ic.className = 'bi bi-arrow-right'; cta.appendChild(ic); cta.hidden = !q('cta_label').value;
    }
    f.addEventListener('input', render); f.addEventListener('change', render);
    var file = f.querySelector('[name=image]');
    if (file) { file.addEventListener('change', function () {
        if (!file.files[0]) { prev.classList.remove('has-img'); return; }
        var r = new FileReader(); r.onload = function (e) { prev.style.setProperty('--pimg', 'url(' + e.target.result + ')'); prev.classList.add('has-img'); }; r.readAsDataURL(file.files[0]);
    }); }
    document.getElementById('pt-suggest').addEventListener('click', function () {
        var key = (f.querySelector('[name=theme]:checked') || {}).value || 'custom', t = THEMES[key];
        q('title').value = t.title; q('subtitle').value = t.sub; q('badge').value = t.badge; render();
    });
    render();
})();
</script>
@endpush
