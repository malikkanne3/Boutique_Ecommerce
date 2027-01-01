{{-- Bulle de message : $m, $kind = 'direct' | 'group' --}}
@php
    $mine = (int) $m->sender_id === (int) auth()->id();
    $url  = $m->attachment_path ? route('chat.attachment', [$kind, $m->id]) : null;
    $read = $kind === 'direct' && $m->is_read;
@endphp
<div class="wa-msg {{ $mine ? 'me' : 'them' }}" data-id="{{ $m->id }}" data-date="{{ $m->created_at->toDateString() }}">
    <div class="wa-bubble">
        @if($kind === 'group' && ! $mine && $m->sender)
            <div class="wa-sender"><x-avatar :user="$m->sender" size="xs" />{{ $m->sender->display_name }}</div>
        @endif
        @if($m->forwarded_from)
            <div class="wa-fwd"><i class="bi bi-reply-fill"></i> Transféré — message de {{ $m->forwarded_from }}</div>
        @endif

        @if($m->type === 'image' && $url)
            <a href="{{ $url }}" target="_blank" rel="noopener"><img src="{{ $url }}" alt="{{ $m->attachment_name }}" class="wa-img" loading="lazy"></a>
        @elseif($m->type === 'file' && $url)
            <a href="{{ $url }}" class="wa-file">
                <i class="bi bi-file-earmark-arrow-down"></i>
                <span><b>{{ $m->attachment_name }}</b><small>{{ $m->file_size_label }} · Télécharger</small></span>
            </a>
        @elseif($m->type === 'location' && $m->has_location)
            <div class="wa-loc">
                <iframe src="{{ $m->embed_map_url }}" loading="lazy" title="Position"></iframe>
                <a href="{{ $m->map_url }}" target="_blank" rel="noopener"><i class="bi bi-geo-alt-fill"></i> Position exacte — ouvrir dans Maps</a>
            </div>
        @endif

        @if($m->body)<span class="wa-text">{{ $m->body }}</span>@endif
        <span class="wa-meta">
            {{ $m->created_at->format('H:i') }}
            @if($mine)<i class="bi bi-check2-all tick {{ $read ? 'read' : '' }}" title="{{ $read ? 'Lu' : 'Envoyé' }}"></i>@endif
        </span>
        <button type="button" class="wa-fwd-btn" data-forward data-kind="{{ $kind }}" data-id="{{ $m->id }}" title="Transférer" aria-label="Transférer ce message"><i class="bi bi-reply-fill" style="transform:scaleX(-1)"></i></button>
    </div>
</div>
