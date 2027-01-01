{{-- Affiches promo de la plateforme (Noël, Pâques, Tabaski…) : diaporama automatique --}}
@php $__posters = \App\Models\Poster::live()->get(); @endphp
@if($__posters->isNotEmpty())
    <div id="poster-carousel" class="carousel slide poster-carousel rise" data-bs-ride="carousel" data-bs-interval="6500" data-bs-touch="true" aria-roledescription="carrousel" aria-label="Offres et promotions">
        @if($__posters->count() > 1)
            <div class="carousel-indicators">
                @foreach($__posters as $i => $p)<button type="button" data-bs-target="#poster-carousel" data-bs-slide-to="{{ $i }}" class="{{ $i === 0 ? 'active' : '' }}" aria-label="Affiche {{ $i + 1 }}" @if($i === 0) aria-current="true" @endif></button>@endforeach
            </div>
        @endif
        <div class="carousel-inner">
            @foreach($__posters as $i => $p)
                <div class="carousel-item {{ $i === 0 ? 'active' : '' }}">@include('partials.poster', ['poster' => $p])</div>
            @endforeach
        </div>
        @if($__posters->count() > 1)
            <button class="carousel-control-prev" type="button" data-bs-target="#poster-carousel" data-bs-slide="prev" aria-label="Précédent"><i class="bi bi-chevron-left"></i></button>
            <button class="carousel-control-next" type="button" data-bs-target="#poster-carousel" data-bs-slide="next" aria-label="Suivant"><i class="bi bi-chevron-right"></i></button>
        @endif
    </div>
@endif
