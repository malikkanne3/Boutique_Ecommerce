@props(['seller', 'size' => 'sm', 'detail' => false])
@php $st = $seller?->shop_status; @endphp
@if($st && $seller->isVendeur())
    <span {{ $attributes->class(['shop-status', 'ss-' . $st['tone'], 'ss-' . $size]) }} title="{{ $st['detail'] }}">
        <i class="bi bi-{{ $st['icon'] }}"></i><b>{{ $st['label'] }}</b>@if($detail)<small>{{ $st['detail'] }}</small>@endif
    </span>
@endif
