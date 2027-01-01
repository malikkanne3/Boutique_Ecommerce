@extends('layouts.dashboard')
@section('title', 'QR code de ma boutique')

@push('styles')
<style>
    .qr-box { background: #fff; border-radius: 22px; padding: 14px; display: inline-block; max-width: 100%; box-shadow: 0 10px 30px rgba(0,0,0,.08); }
    .qr-box canvas { display: block; width: min(320px, 100%); height: auto; image-rendering: pixelated; }
    #poster { background: #fff; color: #1d1437; border-radius: 24px; text-align: center; padding: 2rem 1.5rem; border: 1px solid var(--border); max-width: 520px; margin: 0 auto; }
    #poster .p-logo { width: 64px; height: 64px; border-radius: 16px; }
    #poster h2 { font-weight: 800; letter-spacing: -.02em; margin: .8rem 0 .2rem; overflow-wrap: anywhere; }
    #poster .p-sub { color: #6c6590; margin-bottom: 1rem; }
    #poster canvas { width: min(300px, 100%); height: auto; image-rendering: pixelated; }
    #poster .p-cta { font-weight: 800; font-size: 1.3rem; margin-top: .8rem; color: #7c3aed; }
    #poster .p-url { font-size: .78rem; color: #6c6590; overflow-wrap: anywhere; margin-top: .4rem; }
    @media print {
        .side, .side-backdrop, .topbar, .bottom-nav, .no-print, .toast-zone, #topbar-loader { display: none !important; }
        .layout-sidebar .main { margin-left: 0 !important; }
        .page { padding: 0 !important; }
        #poster { border: 0; max-width: none; padding-top: 2.5cm; }
        #poster canvas { width: 11cm; }
        #poster .p-cta { font-size: 2rem; } #poster h2 { font-size: 2.2rem; } #poster .p-logo { width: 100px; height: 100px; }
    }
</style>
@endpush

@section('content')
<x-page-head title="QR codes" subtitle="Le QR code de votre boutique (ou d'un produit) et l'affiche de la plateforme E-Shop SN." />

<div class="row g-4">
    <div class="col-lg-5 no-print">
        <div class="ui-card rise"><div class="ui-card-body">
            <label class="form-label" for="qr-target">Que doit ouvrir le QR code ?</label>
            <select id="qr-target" class="form-select mb-3">
                <option value="{{ $shopUrl }}" data-label="{{ $shopName }}">Ma boutique (tous mes produits)</option>
                @foreach($products as $p)<option value="{{ route('shop.show', $p) }}" data-label="{{ $p->name }}">Produit : {{ \Illuminate\Support\Str::limit($p->name, 45) }}</option>@endforeach
            </select>
            <div class="text-center mb-3"><div class="qr-box"><canvas id="qr-canvas" aria-label="QR code"></canvas></div></div>
            <div class="d-grid gap-2">
                <button type="button" class="btn btn-primary" id="qr-download"><i class="bi bi-download me-1"></i>Télécharger l'image (PNG)</button>
                <button type="button" class="btn btn-ghost" id="qr-copy"><i class="bi bi-link-45deg me-1"></i>Copier le lien</button>
                <a class="btn btn-whatsapp" id="qr-wa" target="_blank" rel="noopener"><i class="bi bi-whatsapp me-1"></i>Partager le lien sur WhatsApp</a>
            </div>
            <div class="small text-muted mt-3"><i class="bi bi-info-circle me-1"></i>Ce QR code ouvre <b>votre boutique</b> (ou le produit choisi). Il contient l'adresse actuelle de votre site. Si l'adresse change (nouveau lien ngrok, nom de domaine…), régénérez-le et réimprimez-le.</div>
        </div></div>
    </div>

    <div class="col-lg-7">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2 no-print">
            <div class="small text-muted"><i class="bi bi-eye me-1"></i>Affiche de la plateforme <b>E-Shop SN</b> (ce QR code ouvre la plateforme, pas votre boutique)</div>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-sm btn-primary" id="poster-download"><i class="bi bi-download me-1"></i>Télécharger</button>
                <button type="button" class="btn btn-sm btn-soft" onclick="window.print()"><i class="bi bi-printer me-1"></i>Imprimer</button>
            </div>
        </div>
        <div id="poster" class="rise">
            <img class="p-logo" src="{{ asset('images/logo-icon-192.png') }}" alt="">
            <h2>E-Shop SN</h2>
            <div class="p-sub">La marketplace sénégalaise · livraison partout au Sénégal</div>
            <canvas id="poster-canvas" aria-hidden="true"></canvas>
            <div class="p-cta">Scannez pour découvrir E-Shop SN</div>
            <div class="p-url" id="poster-url">{{ $platformUrl }}</div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/vendor/qrcode.js') }}?v={{ @filemtime(public_path('js/vendor/qrcode.js')) }}"></script>
<script>
(function () {
    var sel = document.getElementById('qr-target'), big = document.getElementById('qr-canvas'), poster = document.getElementById('poster-canvas'), PLATFORM = @json($platformUrl);
    function draw(canvas, text, px) {
        var qr = qrcode(0, 'M'); qr.addData(text); qr.make();
        var n = qr.getModuleCount(), m = 4, cell = Math.max(2, Math.floor(px / (n + 2 * m))), size = cell * (n + 2 * m);
        canvas.width = canvas.height = size;
        var ctx = canvas.getContext('2d'); ctx.fillStyle = '#ffffff'; ctx.fillRect(0, 0, size, size); ctx.fillStyle = '#111111';
        for (var r = 0; r < n; r++) for (var c = 0; c < n; c++) if (qr.isDark(r, c)) ctx.fillRect((c + m) * cell, (r + m) * cell, cell, cell);
    }
    function refresh() {
        var url = sel.value, label = sel.options[sel.selectedIndex].getAttribute('data-label');
        draw(big, url, 1024);
        document.getElementById('qr-wa').href = 'https://wa.me/?text=' + encodeURIComponent(label + '\n' + url);
    }
    draw(poster, PLATFORM, 1024);
    sel.addEventListener('change', refresh); refresh();
    document.getElementById('poster-download').addEventListener('click', function () {
        var a = document.createElement('a'); a.href = poster.toDataURL('image/png'); a.download = 'qr-plateforme-eshop-sn.png';
        document.body.appendChild(a); a.click(); a.remove();
    });

    document.getElementById('qr-download').addEventListener('click', function () {
        var a = document.createElement('a'); a.href = big.toDataURL('image/png'); a.download = 'qr-eshop-sn.png';
        document.body.appendChild(a); a.click(); a.remove();
    });
    document.getElementById('qr-copy').addEventListener('click', function () {
        var btn = this, url = sel.value;
        (navigator.clipboard ? navigator.clipboard.writeText(url) : Promise.reject()).then(function () { btn.innerHTML = '<i class="bi bi-check2 me-1"></i>Lien copié'; }, function () { window.prompt('Copiez ce lien :', url); });
    });
})();
</script>
@endpush
