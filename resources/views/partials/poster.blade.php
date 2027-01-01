{{-- Une affiche promo : $poster (modèle Poster) ; $preview = true pour l'aperçu de l'admin --}}
@php
    $t = $poster->theme_data;
    $style = '--p1:' . $t[1] . ';--p2:' . $t[2] . ';--pc:' . $t[3] . ';';
    $deco = $t[4];
    $href = ($preview ?? false) ? null : $poster->href;
    $tag  = $href ? 'a' : 'div';
@endphp
<{{ $tag }} @if($href) href="{{ $href }}" @endif class="poster {{ $poster->image_url ? 'has-img' : '' }}" style="{{ $style }}@if($poster->image_url)--pimg:url('{{ $poster->image_url }}');@endif" data-poster-preview="{{ ($preview ?? false) ? '1' : '0' }}">
    <span class="poster-deco" aria-hidden="true">@foreach($deco as $e)<i>{{ $e }}</i>@endforeach</span>
    <span class="poster-body">
        @php $pc = $poster->coupon; $end = $poster->countdown_end; $badgeTxt = $poster->badge ?: ($pc ? $pc->label : ''); @endphp
        <span class="poster-badge" @if(! $badgeTxt) hidden @endif>{{ $badgeTxt }}</span>
        <b class="poster-title">{{ $poster->title ?: 'Titre de l\'affiche' }}</b>
        <span class="poster-sub" @if(! $poster->subtitle) hidden @endif>{{ $poster->subtitle }}</span>
        @if($pc || ($preview ?? false))
            <span class="poster-code" @if(! $pc) hidden @endif @if($pc) data-copy="{{ $pc->code }}" role="button" tabindex="0" title="Touchez pour copier le code" @endif><i class="bi bi-ticket-perforated"></i> Code <b>{{ $pc ? $pc->code : '' }}</b><em>copier</em></span>
        @endif
        @if($end || ($preview ?? false))
            <span class="poster-count" @if(! $end) hidden @endif @if($end) data-countdown="{{ $end->toIso8601String() }}" @endif><i class="bi bi-alarm"></i> Se termine dans <b>{{ $end ? '…' : '2j 04:12:30' }}</b></span>
        @endif
        <span class="poster-cta" @if(! $poster->cta_label || (! $poster->link_url && ! ($preview ?? false))) hidden @endif>{{ $poster->cta_label }} <i class="bi bi-arrow-right"></i></span>
    </span>
</{{ $tag }}>
