@extends('layouts.dashboard')
@section('title', 'Messages')

@section('content')
@php
    $meId   = auth()->id();
    $inChat = $active || $activeGroup;
    $lastId = $messages->isNotEmpty() ? $messages->last()->id : 0;
    $pollUrl = $active ? route('messages.poll', $active) : ($activeGroup ? route('groups.poll', $activeGroup) : null);
    $totalUnread = $conversations->sum('unread') + $groups->sum('unread_count');
@endphp

<div class="wachat rise {{ $inChat ? 'has-chat' : '' }}" id="wa" data-forward-url="{{ route('messages.forward') }}"
     data-list-url="{{ route('messages.list') }}" data-list-query="{{ $active ? 'u=' . $active->id : ($activeGroup ? 'g=' . $activeGroup->id : '') }}"
     @if($pollUrl) data-poll-url="{{ $pollUrl }}" data-last-id="{{ $lastId }}" data-kind="{{ $active ? 'direct' : 'group' }}" @endif>

    {{-- ============ Colonne des discussions ============ --}}
    <aside class="wa-side">
        <div class="wa-side-head">
            <h2>Discussions @if($totalUnread)<span class="wa-count" id="wa-total-unread">{{ $totalUnread }}</span>@endif</h2>
            <div class="wa-side-actions">
                <button type="button" class="wa-ico" id="wa-new-btn" title="Nouvelle discussion" aria-label="Nouvelle discussion" aria-expanded="false" data-no-loading><i class="bi bi-chat-left-text"></i></button>
                <a href="{{ route('groups.create') }}" class="wa-ico" title="Nouveau groupe" aria-label="Nouveau groupe"><i class="bi bi-people"></i></a>
                <a href="{{ route('announcements.index') }}" class="wa-ico" title="Annonces" aria-label="Annonces"><i class="bi bi-megaphone"></i></a>
            </div>
        </div>

        <div class="wa-tools">
            <label class="wa-search"><i class="bi bi-search"></i><input type="search" id="wa-q" placeholder="Rechercher une discussion" autocomplete="off" aria-label="Rechercher une discussion"></label>
            <div class="wa-chips" role="tablist" aria-label="Filtrer les discussions">
                <button type="button" class="on" data-f="all" data-no-loading>Toutes</button>
                <button type="button" data-f="unread" data-no-loading>Non lues</button>
                <button type="button" data-f="user" data-no-loading>Contacts</button>
                <button type="button" data-f="group" data-no-loading>Groupes</button>
            </div>
        </div>

        {{-- Nouvelle discussion : contacts liés à mes commandes --}}
        <div class="wa-new d-none" id="wa-new">
            <div class="wa-new-title">Écrire à…</div>
            @if($contacts->isEmpty())
                <div class="wa-new-empty"><i class="bi bi-info-circle me-1"></i>Aucun contact pour le moment : vous pourrez écrire aux personnes liées à vos commandes (vendeur, livreur, client).</div>
            @else
                @foreach($contacts->groupBy('role') as $role => $list)
                    <div class="wa-new-role">{{ \App\Models\User::ROLES[$role] ?? 'Client' }}s</div>
                    @foreach($list as $u)
                        <a href="{{ route('messages.conversation', $u) }}" class="wa-new-item">
                            <x-avatar :user="$u" size="md" :presence="true" />
                            <span class="min-w-0"><b>{{ $u->display_name }}</b><small class="{{ $u->is_online ? 'online-txt' : '' }}">{{ $u->last_seen_label }}</small></span>
                        </a>
                    @endforeach
                @endforeach
            @endif
        </div>

        <div class="wa-items" id="wa-items">@include('messages._list')</div>
    </aside>

    {{-- ============ Conversation ============ --}}
    <section class="wa-chat">
        @if($active)
            <header class="wa-head">
                <a href="{{ route('messages.index') }}" class="wa-back" aria-label="Retour aux discussions"><i class="bi bi-arrow-left"></i></a>
                <x-avatar :user="$active" size="md" :presence="true" />
                <div class="wa-who">
                    <b class="text-truncate">{{ $active->display_name }}</b>
                    <small id="wa-status" class="{{ $active->is_online ? 'on' : '' }}"><i class="wa-dot {{ $active->is_online ? 'on' : '' }}"></i><span>{{ $active->last_seen_label }}</span></small>
                </div>
                <x-role-badge :role="$active->role" />
            </header>
            <div class="wa-body" id="wa-body">
                @php $prev = null; @endphp
                @forelse($messages as $m)
                    @if($prev !== $m->created_at->toDateString())
                        <div class="wa-day"><span>{{ \App\Support\ChatTime::dayLabel($m->created_at) }}</span></div>
                        @php $prev = $m->created_at->toDateString(); @endphp
                    @endif
                    @include('messages._bubble', ['m' => $m, 'kind' => 'direct'])
                @empty
                    <div class="wa-hello" id="wa-hello"><i class="bi bi-chat-heart"></i><p>Dites bonjour à <b>{{ $active->display_name }}</b> 👋</p></div>
                @endforelse
            </div>
            <button type="button" class="wa-down d-none" id="wa-down" aria-label="Aller aux derniers messages"><i class="bi bi-chevron-double-down"></i><span id="wa-down-n"></span></button>
            @include('messages._composer', ['action' => route('messages.send', $active)])

        @elseif($activeGroup)
            @php $iCreate = $activeGroup->isCreator(auth()->user()); @endphp
            <header class="wa-head">
                <a href="{{ route('messages.index') }}" class="wa-back" aria-label="Retour aux discussions"><i class="bi bi-arrow-left"></i></a>
                <x-group-avatar :group="$activeGroup" :size="42" />
                <div class="wa-who">
                    <b class="text-truncate">{{ $activeGroup->name }}</b>
                    <small class="text-truncate"><span>{{ $activeGroup->members->pluck('display_name')->map(fn ($n) => \Illuminate\Support\Str::before($n, ' '))->implode(', ') }}</span></small>
                </div>
                <button class="wa-ico" data-bs-toggle="collapse" data-bs-target="#group-panel" data-no-loading title="Membres du groupe" aria-label="Membres du groupe"><i class="bi bi-person-lines-fill"></i></button>
            </header>
            <div class="collapse" id="group-panel">
                <div class="wa-members">
                    <div class="wa-new-role">{{ $activeGroup->members->count() }} membre(s)</div>
                    @foreach($activeGroup->members as $mb)
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <x-avatar :user="$mb" size="sm" :presence="true" />
                            <span class="flex-grow-1 small min-w-0"><b>{{ $mb->display_name }}</b> <x-role-badge :role="$mb->role" />@if($activeGroup->isCreator($mb)) <span class="pill pill-warn">Créateur</span>@endif<br><small class="{{ $mb->is_online ? 'online-txt' : 'text-muted' }}">{{ $mb->last_seen_label }}</small></span>
                            @if($iCreate && ! $activeGroup->isCreator($mb))
                                <form action="{{ route('groups.members.remove', [$activeGroup, $mb]) }}" method="POST" data-confirm="Retirer {{ $mb->name }} du groupe ?">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" aria-label="Retirer"><i class="bi bi-x-lg"></i></button></form>
                            @endif
                        </div>
                    @endforeach
                    @if($iCreate)
                        <form action="{{ route('groups.photo', $activeGroup) }}" method="POST" enctype="multipart/form-data" class="mt-3 pt-3 border-top">@csrf
                            <label class="form-label small fw-bold mb-1">Photo du groupe</label>
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <x-group-avatar :group="$activeGroup" :size="46" />
                                <input type="file" name="photo" accept="image/*" class="form-control form-control-sm" style="max-width:240px" required>
                                <button class="btn btn-sm btn-primary">Enregistrer</button>
                                @if($activeGroup->photo)<button class="btn btn-sm btn-outline-danger" name="remove" value="1" formnovalidate onclick="this.form.photo.required=false"><i class="bi bi-trash3"></i></button>@endif
                            </div>
                        </form>
                    @endif
                    @if($iCreate && isset($addable) && $addable->isNotEmpty())
                        <form action="{{ route('groups.members.add', $activeGroup) }}" method="POST" class="mt-3">@csrf
                            <label class="form-label small">Ajouter des membres</label>
                            <select name="members[]" class="form-select form-select-sm mb-2" multiple size="4">@foreach($addable as $u)<option value="{{ $u->id }}">{{ $u->display_name }} — {{ $u->role_label }}</option>@endforeach</select>
                            <button class="btn btn-sm btn-primary"><i class="bi bi-person-plus me-1"></i>Ajouter</button>
                        </form>
                    @endif
                    <div class="mt-3">
                        @if($iCreate)
                            <form action="{{ route('groups.destroy', $activeGroup) }}" method="POST" class="d-inline" data-confirm="Supprimer ce groupe et tous ses messages ?">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash me-1"></i>Supprimer le groupe</button></form>
                        @else
                            <form action="{{ route('groups.leave', $activeGroup) }}" method="POST" class="d-inline" data-confirm="Quitter ce groupe ?">@csrf<button class="btn btn-sm btn-outline-danger"><i class="bi bi-box-arrow-left me-1"></i>Quitter le groupe</button></form>
                        @endif
                    </div>
                </div>
            </div>
            <div class="wa-body" id="wa-body">
                @php $prev = null; @endphp
                @forelse($messages as $m)
                    @if($prev !== $m->created_at->toDateString())
                        <div class="wa-day"><span>{{ \App\Support\ChatTime::dayLabel($m->created_at) }}</span></div>
                        @php $prev = $m->created_at->toDateString(); @endphp
                    @endif
                    @include('messages._bubble', ['m' => $m, 'kind' => 'group'])
                @empty
                    <div class="wa-hello" id="wa-hello"><i class="bi bi-people"></i><p>Lancez la discussion du groupe 👋</p></div>
                @endforelse
            </div>
            <button type="button" class="wa-down d-none" id="wa-down" aria-label="Aller aux derniers messages"><i class="bi bi-chevron-double-down"></i><span id="wa-down-n"></span></button>
            @include('messages._composer', ['action' => route('groups.send', $activeGroup)])

        @else
            <div class="wa-welcome">
                <div class="wa-welcome-ico"><i class="bi bi-chat-dots-fill"></i></div>
                <h3>Vos discussions</h3>
                <p>Choisissez une discussion à gauche, ou démarrez-en une nouvelle. Vous voyez quand vos interlocuteurs sont <b class="online-txt">en ligne</b> et quand ils ont été vus pour la dernière fois.</p>
                <div class="d-flex gap-2 flex-wrap justify-content-center">
                    <button type="button" class="btn btn-primary" id="wa-welcome-new" data-no-loading><i class="bi bi-chat-left-text me-1"></i>Nouvelle discussion</button>
                    <a href="{{ route('groups.create') }}" class="btn btn-soft"><i class="bi bi-people me-1"></i>Créer un groupe</a>
                </div>
            </div>
        @endif
    </section>
</div>

@if($inChat)
    @include('messages._forward-modal')
@endif
@endsection

@push('scripts')
<script src="{{ asset('js/chat.js') }}?v={{ @filemtime(public_path('js/chat.js')) }}"></script>
@endpush
