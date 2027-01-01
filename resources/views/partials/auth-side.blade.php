{{-- Panneau gauche des pages de connexion : $meta (voir App\Support\AuthTheme) --}}
<aside class="auth-side">
    <i class="orb o1"></i><i class="orb o2"></i><i class="orb o3"></i>
    <a href="{{ route('home') }}" class="auth-brand" aria-label="E-Shop SN"><img src="{{ asset('images/logo-white.svg') }}" alt="E-Shop SN"></a>

    <div class="auth-hero">
        <span class="auth-badge"><i class="bi bi-{{ $meta['icon'] }}"></i> {{ $meta['badge'] }}</span>
        <h2>{{ $meta['headline'] }}</h2>
        <p>{{ $meta['tag'] }}</p>

        <div class="auth-feats">
            @foreach($meta['feats'] as [$ico, $t, $d])
                <div class="auth-feat"><i class="bi bi-{{ $ico }}"></i><div><b>{{ $t }}</b><span>{{ $d }}</span></div></div>
            @endforeach
        </div>

        <div class="glass-stack" aria-hidden="true">
            @foreach($meta['glass'] as [$ico, $t, $d, $end])
                <div class="glass"><span class="g-ico"><i class="bi bi-{{ $ico }}"></i></span><div><b>{{ $t }}</b><small>{{ $d }}</small></div><span class="g-end">{{ $end }}</span></div>
            @endforeach
        </div>
    </div>

    <div class="auth-foot">
        <span>&copy; {{ date('Y') }} E-ShopSN · Dakar, Sénégal</span>
        <span><i class="bi bi-lock-fill"></i>Connexion sécurisée</span>
    </div>
</aside>
