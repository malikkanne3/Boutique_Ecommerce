@php
    // Vos photos : public/images/auth/client-1.jpg, vendeur-1.jpg… Sinon, les images des catégories.
    $fallback = \App\Models\Category::whereNotNull('image')->get()->pluck('image_url')->filter()->values();
    $sets = [];
    foreach (['client', 'vendeur'] as $i => $who) {
        $own = collect(glob(public_path("images/auth/$who*.{jpg,jpeg,png,webp}"), GLOB_BRACE))->map(fn ($f) => asset('images/auth/'.basename($f)));
        $sets[$who] = ($own->count() ? $own : ($i ? $fallback->reverse() : $fallback))->take(4)->values();
    }
@endphp
@foreach($sets as $who => $photos)
    <div class="ap ap-{{ $who }}" aria-hidden="true">
        @foreach($photos as $url)<i style="background-image:url('{{ $url }}');animation-delay:{{ $loop->index * 6 }}s;animation-duration:{{ $photos->count() * 6 }}s" class="n{{ $photos->count() }}"></i>@endforeach
    </div>
@endforeach
