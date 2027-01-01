{{-- Calendrier global (vendeur / livreur / admin). Données : GET calendar.events ; script : public/js/calendar.js --}}
<div class="panel cal rise" data-url="{{ route('calendar.events') }}">
    <div class="panel-head">
        <h3 class="panel-title"><i class="bi bi-calendar3"></i>Calendrier</h3>
        <div class="cal-nav">
            <button type="button" class="cal-btn" data-cal-prev aria-label="Mois précédent"><i class="bi bi-chevron-left"></i></button>
            <span class="cal-title" data-cal-title aria-live="polite">…</span>
            <button type="button" class="cal-btn" data-cal-next aria-label="Mois suivant"><i class="bi bi-chevron-right"></i></button>
            <button type="button" class="cal-today" data-cal-today>Aujourd'hui</button>
        </div>
    </div>
    <div class="cal-body">
        <div class="cal-main">
            <div class="cal-dow" aria-hidden="true"><span>Lun</span><span>Mar</span><span>Mer</span><span>Jeu</span><span>Ven</span><span>Sam</span><span>Dim</span></div>
            <div class="cal-grid" data-cal-grid role="group" aria-label="Jours du mois"></div>
            <div class="cal-legend" data-cal-legend></div>
        </div>
        <aside class="cal-agenda">
            <div class="cal-agenda-head"><b data-cal-day-title>…</b><span data-cal-day-count></span></div>
            <div class="cal-list" data-cal-list></div>
            <div class="cal-summary" data-cal-summary></div>
        </aside>
    </div>
</div>
@once
    @push('scripts')<script src="{{ asset('js/calendar.js') }}?v={{ @filemtime(public_path('js/calendar.js')) }}"></script>@endpush
@endonce
