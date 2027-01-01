@php
    $imgs = \Illuminate\Support\Facades\Cache::remember('filter-images-' . request()->getHost(), 60, function () {
    $imgs = ['seller' => [], 'category' => []];
    foreach (\App\Models\User::where('role', 'vendeur')->get() as $u) { if ($u->photo_url) $imgs['seller'][$u->id] = $u->photo_url; }
    foreach (\App\Models\Category::all() as $c) { if ($c->image_url) $imgs['category'][$c->id] = $imgs['category'][$c->slug] = $c->image_url; }
        return $imgs;
    });
@endphp
<script src="{{ asset('js/smart.js') }}?v={{ @filemtime(public_path('js/smart.js')) }}" data-imgs='@json($imgs)' data-stamp="{{ auth()->check() ? route('live.stamp') : '' }}" data-support="{{ auth()->check() ? route('support.send') : '' }}" data-token="{{ csrf_token() }}"></script>
