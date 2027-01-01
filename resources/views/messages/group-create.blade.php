@extends('layouts.dashboard')
@section('title', 'Nouveau groupe')

@section('content')
<x-page-head title="Nouveau groupe" subtitle="Réunissez plusieurs personnes dans une même discussion.">
    <x-slot:actions><a href="{{ route('messages.index') }}" class="btn btn-ghost"><i class="bi bi-arrow-left me-1"></i>Messagerie</a></x-slot:actions>
</x-page-head>

<div class="row"><div class="col-lg-7">
<form method="POST" action="{{ route('groups.store') }}" enctype="multipart/form-data" class="ui-card rise">
    @csrf
    <div class="ui-card-body">
        <label class="avatar-up" for="grp-photo">
            <span class="au-pic" id="au-pic"><i class="bi bi-camera"></i></span>
            <span><b id="au-name">Photo du groupe</b><small>Facultatif · visible par tous les membres</small></span>
            <input type="file" id="grp-photo" name="photo" accept="image/*" data-avatar-input>
        </label>
        @error('photo')<div class="text-danger small mb-2">{{ $message }}</div>@enderror

        <div class="mb-3"><label class="form-label">Nom du groupe</label>
            <input type="text" name="name" value="{{ old('name') }}" maxlength="100" class="form-control @error('name') is-invalid @enderror" placeholder="Ex : Livraisons de la semaine" required>
            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>

        <label class="form-label">Membres <small class="text-muted">(parmi les personnes que vous pouvez contacter)</small></label>
        <input type="search" id="member-search" class="form-control form-control-sm mb-2" placeholder="Rechercher…">
        <div style="max-height:320px;overflow:auto" class="border rounded-3">
            @forelse($contacts as $u)
                <label class="d-flex align-items-center gap-3 p-2 border-bottom member-row" style="cursor:pointer;margin:0">
                    <input type="checkbox" name="members[]" value="{{ $u->id }}" class="form-check-input m-0" @checked(in_array($u->id, old('members', [])))>
                    <x-avatar :user="$u" size="sm" />
                    <span class="flex-grow-1"><b class="small">{{ $u->display_name }}</b><br><small class="text-muted">{{ $u->role_label }}</small></span>
                </label>
            @empty
                <div class="p-3 text-muted small">Aucun contact disponible pour l'instant.</div>
            @endforelse
        </div>
        @error('members')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
        <div class="small text-muted mt-2"><i class="bi bi-info-circle me-1"></i>Vous serez le créateur : vous pourrez ajouter ou retirer des membres et supprimer le groupe.</div>
        <button class="btn btn-primary btn-lg mt-4"><i class="bi bi-people me-1"></i>Créer le groupe</button>
    </div>
</form>
</div></div>
@endsection

@push('scripts')
<script src="{{ asset('js/auth.js') }}?v={{ @filemtime(public_path('js/auth.js')) }}"></script>
<style>
    .avatar-up { display: flex; align-items: center; gap: 1rem; padding: .75rem; border: 1.5px dashed var(--border); border-radius: 18px; background: var(--surface-2); margin-bottom: 1rem; position: relative; cursor: pointer; }
    .avatar-up:hover { border-color: var(--accent); background: var(--accent-soft); }
    .avatar-up .au-pic { width: 62px; height: 62px; border-radius: 50%; flex-shrink: 0; display: grid; place-items: center; font-size: 1.5rem; color: var(--accent); background: var(--accent-soft); overflow: hidden; }
    .avatar-up .au-pic img { width: 100%; height: 100%; object-fit: cover; }
    .avatar-up b { display: block; font-size: .9rem; } .avatar-up small { color: var(--muted); font-size: .75rem; display: block; }
    .avatar-up input[type=file] { position: absolute; width: 1px; height: 1px; opacity: 0; }
</style>
<script>
document.getElementById('member-search').addEventListener('input', function () {
    var q = this.value.toLowerCase();
    document.querySelectorAll('.member-row').forEach(function (r) { r.style.display = r.textContent.toLowerCase().indexOf(q) > -1 ? '' : 'none'; });
});
</script>
@endpush
