{{-- Quantité limitée (optionnelle) d'un produit : modification rapide. $p, $prefix --}}
<form action="{{ route($prefix.'.products.stock', $p) }}" method="POST" class="stock-quick" data-no-loading>
    @csrf @method('PATCH')
    <label class="stock-lbl" for="sq-{{ $p->id }}"><i class="bi bi-boxes"></i>Quantité</label>
    <input id="sq-{{ $p->id }}" type="number" name="stock_qty" min="0" max="100000" inputmode="numeric" value="{{ $p->stock_qty }}" placeholder="Illimitée" class="form-control form-control-sm" aria-label="Quantité en stock (vide = illimitée)">
    <button class="btn btn-soft btn-sm" aria-label="Enregistrer la quantité"><i class="bi bi-check2"></i></button>
</form>
