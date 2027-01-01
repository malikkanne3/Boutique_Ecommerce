@extends('layouts.dashboard')
@section('title', 'Modifier la catégorie')

@section('content')
@php $cat = $category; @endphp
<x-page-head title="Modifier la catégorie">
    <x-slot:actions><a href="{{ route('admin.categories.index') }}" class="btn btn-ghost"><i class="bi bi-arrow-left me-1"></i>Retour</a></x-slot:actions>
</x-page-head>
<div class="row"><div class="col-lg-6">
<form method="POST" action="{{ route('admin.categories.update', $category) }}" class="ui-card rise" enctype="multipart/form-data">
    @csrf @method('PUT')
    <div class="ui-card-body">
        <div class="mb-3"><label class="form-label">Nom</label>
            <input type="text" name="name" value="{{ old('name', $cat->name) }}" class="form-control @error('name') is-invalid @enderror" required>
            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
        @include('admin.categories._color')
        <div class="mb-3"><label class="form-label">Description</label>
            <textarea name="description" rows="4" class="form-control">{{ old('description', $cat->description) }}</textarea></div>
        <div class="mb-3"><label class="form-label">Image de la catégorie <small class="text-muted">(pour l'identifier facilement)</small></label>
            <div class="d-flex align-items-center gap-3">
                <span class="cat-thumb lg" id="cat-prev">@if($cat->image_url)<img src="{{ $cat->image_url }}" alt="">@else<i class="bi bi-image"></i>@endif</span>
                <div class="flex-grow-1 min-w-0"><input type="file" name="image" id="cat-img" accept="image/*" class="form-control form-control-sm @error('image') is-invalid @enderror">
                    @error('image')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    @if($cat->image)<div class="form-check mt-1"><input class="form-check-input" type="checkbox" name="remove_image" value="1" id="rm-cat"><label class="form-check-label small" for="rm-cat">Retirer l'image</label></div>@endif
                    <div class="form-text">Image carrée recommandée (JPG, PNG ou WEBP).</div></div>
            </div></div>
        <button class="btn btn-primary px-4">Enregistrer</button>
    </div>
</form>
</div></div>
@endsection

@push('scripts')
<script>
document.getElementById('cat-img').addEventListener('change', function () {
    var f = this.files[0], box = document.getElementById('cat-prev'); if (!f) { return; }
    var r = new FileReader(); r.onload = function (e) { box.innerHTML = '<img src="' + e.target.result + '" alt="">'; }; r.readAsDataURL(f);
});
</script>
@endpush
