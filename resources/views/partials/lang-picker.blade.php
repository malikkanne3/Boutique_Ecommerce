<details class="lang" translate="no">
    <summary class="icon-btn" aria-label="Choisir la langue"><span class="lang-ico"><i class="bi bi-globe2"></i></span><b>FR</b></summary>
    <div>
        @foreach(['fr' => 'Français', 'en' => 'English', 'wo' => 'Wolof'] as $code => $name)
            <button type="button" data-lang-set="{{ $code }}"><span class="d-flex align-items-center gap-2"><img class="flag" src="{{ asset('images/flag-'.$code.'.svg').'?v=orbe' }}" alt="" width="21" height="14">{{ $name }}</span><i class="bi bi-check2"></i></button>
        @endforeach
    </div>
</details>
