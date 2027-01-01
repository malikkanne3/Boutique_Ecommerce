{{-- Panneau « Transférer à… » (façon WhatsApp) : plusieurs destinataires, sans rechargement. Variables : $contacts, $groups --}}
<div class="fw" id="fw" hidden>
    <div class="fw-backdrop" data-fw-close></div>
    <div class="fw-panel" role="dialog" aria-modal="true" aria-labelledby="fw-title">
        <div class="fw-head">
            <button type="button" class="wa-ico" data-fw-close aria-label="Fermer"><i class="bi bi-x-lg"></i></button>
            <h3 id="fw-title">Transférer à…</h3>
        </div>
        <label class="wa-search fw-search"><i class="bi bi-search"></i><input type="search" id="fw-q" placeholder="Rechercher" autocomplete="off" aria-label="Rechercher un contact ou un groupe"></label>
        <div class="fw-list" id="fw-list">
            @if($groups->isNotEmpty())<div class="fw-sep">Groupes</div>@endif
            @foreach($groups as $g)
                <label class="fw-item" data-name="{{ mb_strtolower($g->name) }}">
                    <input type="checkbox" value="group:{{ $g->id }}">
                    <x-group-avatar :group="$g" :size="42" />
                    <span class="fw-name"><b>{{ $g->name }}</b><small>Groupe</small></span>
                    <i class="bi bi-check-circle-fill fw-tick"></i>
                </label>
            @endforeach
            @if($contacts->isNotEmpty())<div class="fw-sep">Contacts</div>@endif
            @foreach($contacts as $u)
                <label class="fw-item" data-name="{{ mb_strtolower($u->display_name) }}">
                    <input type="checkbox" value="user:{{ $u->id }}">
                    <x-avatar :user="$u" size="md" :presence="true" />
                    <span class="fw-name"><b>{{ $u->display_name }}</b><small>{{ $u->role_label }} · {{ $u->last_seen_label }}</small></span>
                    <i class="bi bi-check-circle-fill fw-tick"></i>
                </label>
            @endforeach
            @if($groups->isEmpty() && $contacts->isEmpty())<div class="wa-empty-list"><i class="bi bi-people"></i><span>Aucun contact ni groupe vers qui transférer.</span></div>@endif
            <div class="wa-noresult d-none" id="fw-none"><i class="bi bi-search"></i>Aucun résultat</div>
        </div>
        <div class="fw-err d-none" id="fw-err" role="alert"></div>
        <div class="fw-foot">
            <span class="fw-hint"><i class="bi bi-info-circle me-1"></i>Le message est copié avec la mention « Transféré ».</span>
            <button type="button" class="btn btn-primary" id="fw-send" disabled><i class="bi bi-send-fill me-1"></i><span>Transférer</span></button>
        </div>
    </div>
</div>
<div class="wa-toast" id="wa-toast" role="status" aria-live="polite" hidden></div>
