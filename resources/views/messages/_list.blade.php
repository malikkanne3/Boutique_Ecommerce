{{-- Éléments de la liste des discussions (rafraîchie en direct) : $groups, $conversations, $active, $activeGroup --}}
@php $meId = auth()->id(); @endphp
@foreach($groups as $g)
    @php $last = $g->last_message; @endphp
    <a href="{{ route('groups.show', $g) }}" class="wa-item {{ $activeGroup && $activeGroup->id === $g->id ? 'active' : '' }} {{ $g->unread_count ? 'has-unread' : '' }}"
       data-kind="group" data-name="{{ mb_strtolower($g->name) }}" data-unread="{{ (int) $g->unread_count }}">
        <x-group-avatar :group="$g" :size="58" />
        <span class="wa-item-main">
            <span class="wa-item-top"><b>{{ $g->name }}</b><small>{{ $last ? \App\Support\ChatTime::listTime($last->created_at) : '' }}</small></span>
            <span class="wa-item-bot">
                <span class="wa-snippet">@if($last){{ $last->sender_id === $meId ? 'Vous : ' : (optional($last->sender)->display_name ? \Illuminate\Support\Str::before($last->sender->display_name, ' ') . ' : ' : '') }}{{ $last->preview_text }}@else Aucun message @endif</span>
                @if($g->unread_count)<span class="wa-badge">{{ $g->unread_count > 99 ? '99+' : $g->unread_count }}</span>@endif
            </span>
        </span>
    </a>
@endforeach

@foreach($conversations as $c)
    @php $mineLast = $c->last->sender_id === $meId; @endphp
    <a href="{{ route('messages.conversation', $c->user) }}" class="wa-item {{ $active && $active->id === $c->user->id ? 'active' : '' }} {{ $c->unread ? 'has-unread' : '' }}"
       data-kind="user" data-name="{{ mb_strtolower($c->user->display_name) }}" data-unread="{{ (int) $c->unread }}">
        <x-avatar :user="$c->user" size="lg" :presence="true" />
        <span class="wa-item-main">
            <span class="wa-item-top"><b>{{ $c->user->display_name }}</b><small class="{{ $c->unread ? 'unread' : '' }}">{{ \App\Support\ChatTime::listTime($c->last->created_at) }}</small></span>
            <span class="wa-item-bot">
                <span class="wa-snippet">@if($mineLast)<i class="bi bi-check2-all tick {{ $c->last->is_read ? 'read' : '' }}"></i>@endif{{ $c->last->preview_text }}</span>
                @if($c->unread)<span class="wa-badge">{{ $c->unread > 99 ? '99+' : $c->unread }}</span>@endif
            </span>
        </span>
    </a>
@endforeach

@if($groups->isEmpty() && $conversations->isEmpty())
    <div class="wa-empty-list"><i class="bi bi-chat-heart"></i><b>Aucune discussion</b><span>Touchez « + » pour écrire à une personne liée à vos commandes, ou créez un groupe.</span></div>
@endif
<div class="wa-noresult d-none"><i class="bi bi-search"></i>Aucun résultat</div>
