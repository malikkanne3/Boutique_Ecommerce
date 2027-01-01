@props(['icon' => 'graph-up', 'label', 'value', 'suffix' => '', 'tone' => '', 'trend' => null, 'series' => null, 'foot' => null])
@php
    $num = is_numeric($value) ? (float) $value : null;
    $spark = $series ? \App\Support\Stats::spark($series) : null;
    $arrows = ['up' => 'arrow-up-right', 'down' => 'arrow-down-right', 'flat' => 'dash'];
@endphp
<div {{ $attributes->merge(['class' => 'kpi']) }}>
    <div class="kpi-top">
        <span class="kpi-ico {{ $tone ? 't-'.$tone : '' }}"><i class="bi bi-{{ $icon }}"></i></span>
        @if($trend)<span class="kpi-trend {{ $trend['dir'] }}" title="Par rapport à la période précédente"><i class="bi bi-{{ $arrows[$trend['dir']] ?? 'dash' }}"></i>{{ $trend['pct'] }}%</span>@endif
    </div>
    @if($num !== null)
        <div class="kpi-value" data-count="{{ $num }}" data-suffix="{{ $suffix }}">{{ number_format($num, 0, ',', ' ') }}{{ $suffix }}</div>
    @else
        <div class="kpi-value">{{ $value }}{{ $suffix }}</div>
    @endif
    <div class="kpi-label">{{ $label }}</div>
    @if($foot)<div class="kpi-foot">{{ $foot }}</div>@endif
    @if($spark)
        <svg class="spark" viewBox="0 0 100 32" preserveAspectRatio="none" aria-hidden="true"><path class="area" d="{{ $spark['area'] }}"/><path class="line" d="{{ $spark['line'] }}"/></svg>
    @endif
</div>
