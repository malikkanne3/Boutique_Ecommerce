{{-- Fenêtre « Changer le rôle » partagée (liste + fiche utilisateur). Les boutons déclencheurs portent les data-* utilisés ci-dessous. --}}
<div class="modal fade" id="roleModal" tabindex="-1" aria-labelledby="roleModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" id="role-form" class="modal-content" style="background:var(--surface);color:var(--text);border-radius:20px">
            @csrf
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold" id="roleModalTitle">Changer le rôle</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted mb-3">Compte : <b id="role-user-name" class="text-reset"></b> — rôle actuel : <b id="role-current-label" class="text-reset"></b></p>
                <label class="form-label" for="role-select">Nouveau rôle</label>
                <select name="role" id="role-select" class="form-select" required>
                    <option value="vendeur">Vendeur</option>
                    <option value="livreur">Livreur</option>
                    <option value="admin">Administrateur</option>
                </select>
                <div id="role-shop-wrap" class="mt-3" style="display:none">
                    <label class="form-label" for="role-shop">Nom de la boutique</label>
                    <input type="text" name="shop_name" id="role-shop" class="form-control" maxlength="120" placeholder="Ex : Boutique Awa">
                </div>
                <div class="alert alert-warning small mt-3 mb-0">
                    <i class="bi bi-info-circle me-1"></i>Le compte change d'espace de connexion et reçoit un e-mail. Si c'est un vendeur, ses produits seront masqués. Le changement est refusé tant que des commandes ou livraisons sont en cours.
                </div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-ghost" data-bs-dismiss="modal">Annuler</button>
                <button class="btn btn-primary"><i class="bi bi-arrow-repeat me-1"></i>Changer le rôle</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
(function () {
    var modal = document.getElementById('roleModal');
    if (!modal) return;
    var form = document.getElementById('role-form'), select = document.getElementById('role-select'),
        shopWrap = document.getElementById('role-shop-wrap'), shop = document.getElementById('role-shop');
    var hasShop = false;

    function syncShop() {
        var need = select.value === 'vendeur' && !hasShop;
        shopWrap.style.display = need ? '' : 'none';
        shop.required = need;
    }
    modal.addEventListener('show.bs.modal', function (e) {
        var b = e.relatedTarget; if (!b) return;
        var current = b.getAttribute('data-role');
        hasShop = b.getAttribute('data-has-shop') === '1';
        form.setAttribute('action', b.getAttribute('data-action'));
        document.getElementById('role-user-name').textContent = b.getAttribute('data-name');
        document.getElementById('role-current-label').textContent = b.getAttribute('data-role-label');
        var first = null;
        Array.prototype.forEach.call(select.options, function (o) {
            o.disabled = o.value === current; o.hidden = o.value === current;
            if (!o.disabled && first === null) first = o.value;
        });
        select.value = first;
        shop.value = '';
        syncShop();
    });
    select.addEventListener('change', syncShop);
})();
</script>
@endpush
