@props(['group', 'size' => 58])
@if($group->photo_url)
    <img src="{{ $group->photo_url }}" alt="{{ $group->name }}" class="grp-img" style="width:{{ $size }}px;height:{{ $size }}px" loading="lazy">
@else
    <span class="wa-grp-ico" style="width:{{ $size }}px;height:{{ $size }}px;font-size:{{ round($size * .4) }}px"><i class="bi bi-people-fill"></i></span>
@endif
