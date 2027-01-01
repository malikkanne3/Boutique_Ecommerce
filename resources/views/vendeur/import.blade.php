@extends('layouts.dashboard')
@section('title', 'Importer des produits')

@section('content')
<x-page-head title="Importer des produits" subtitle="Ajoutez des dizaines de produits d'un coup avec un fichier Excel ou CSV.">
    <x-slot:actions><a href="{{ route('vendeur.products.index') }}" class="btn btn-ghost"><i class="bi bi-arrow-left me-1"></i>Mes produits</a></x-slot:actions>
</x-page-head>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="ui-card rise h-100"><div class="ui-card-body">
            <h6 class="fw-bold mb-3"><span class="imp-n">1</span>Téléchargez le modèle</h6>
            <p class="small text-muted">Remplissez-le dans Excel, Google Sheets ou LibreOffice, puis enregistrez-le en <b>.xlsx</b> ou <b>.csv</b>.</p>
            <a href="{{ route('vendeur.import.template') }}" class="btn btn-soft w-100 mb-4"><i class="bi bi-file-earmark-spreadsheet me-1"></i>Télécharger le modèle (CSV)</a>

            <h6 class="fw-bold mb-3"><span class="imp-n">2</span>Envoyez votre fichier</h6>
            <form action="{{ route('vendeur.import.preview') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <label class="imp-drop" for="imp-file">
                    <i class="bi bi-cloud-arrow-up"></i>
                    <b id="imp-name">Choisir un fichier .xlsx ou .csv</b>
                    <small>500 produits maximum par import · 5 Mo</small>
                    <input type="file" id="imp-file" name="file" accept=".xlsx,.xlsm,.csv,.txt,text/csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" required>
                </label>
                @error('file')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
                <button class="btn btn-primary btn-lg w-100 mt-3"><i class="bi bi-search me-1"></i>Vérifier le fichier</button>
                <div class="form-text text-center mt-2">Rien n'est enregistré à cette étape : vous voyez d'abord un aperçu.</div>
            </form>
        </div></div>
    </div>

    <div class="col-lg-6">
        <div class="ui-card rise h-100"><div class="ui-card-body">
            <h6 class="fw-bold mb-3"><i class="bi bi-table me-1 text-accent"></i>Colonnes du fichier</h6>
            <div class="table-responsive"><table class="table table-sm align-middle imp-cols">
                <thead><tr><th>Colonne</th><th>Contenu</th></tr></thead>
                <tbody>
                    <tr><td><b>Nom</b> <span class="req">obligatoire</span></td><td>Nom du produit</td></tr>
                    <tr><td><b>Catégorie</b> <span class="req">obligatoire</span></td><td>Une catégorie existante : <span class="text-muted">{{ $categories->take(8)->implode(', ') }}{{ $categories->count() > 8 ? '…' : '' }}</span></td></tr>
                    <tr><td><b>Prix</b> <span class="req">obligatoire</span></td><td>En FCFA : 15000 ou « 15 000 »</td></tr>
                    <tr><td>Description</td><td>Texte libre</td></tr>
                    <tr><td>Disponible</td><td>oui / non (par défaut : oui)</td></tr>
                    <tr><td>Quantité</td><td>Vide = illimitée ; 0 = en rupture</td></tr>
                    <tr><td>Tailles</td><td>S, M, L (séparées par des virgules)</td></tr>
                    <tr><td>Couleurs</td><td>Rouge, Bleu</td></tr>
                    <tr><td>Image</td><td>Lien d'une photo (http…) — vous pourrez aussi ajouter des photos ensuite</td></tr>
                    <tr><td>Réduction %</td><td>1 à 90 (facultatif)</td></tr>
                    <tr><td>Fin de la réduction</td><td>31/12/2026 (facultatif)</td></tr>
                </tbody>
            </table></div>
            <div class="alert alert-info small mb-0"><i class="bi bi-lightbulb me-1"></i>Les en-têtes peuvent être écrits avec ou sans accents. Les produits déjà présents dans votre boutique (même nom) sont signalés pour éviter les doublons.</div>
        </div></div>
    </div>
</div>
@endsection

@push('scripts')
<script>document.getElementById('imp-file').addEventListener('change', function () { var f = this.files[0]; document.getElementById('imp-name').textContent = f ? f.name : 'Choisir un fichier .xlsx ou .csv'; });</script>
@endpush
