@props(['percent' => 0, 'label' => '', 'size' => 112, 'tone' => ''])
@php $p = max(0, min(100, (float) $percent)); $c = 282.74; @endphp
<div class="ring" style="--size:{{ $size }}px">
    <svg viewBox="0 0 100 100" aria-hidden="true"><circle class="bg" cx="50" cy="50" r="45"/><circle class="fg {{ $tone }}" cx="50" cy="50" r="45" style="--c:{{ $c }};--off:{{ round($c * (1 - $p / 100), 2) }}"/></svg>
    <div class="val"><span data-count="{{ round($p) }}" data-suffix="%">{{ round($p) }}%</span>@if($label)<small>{{ $label }}</small>@endif</div>
</div>
