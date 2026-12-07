@props(['user' => null, 'label' => false])
@if($user && $user->is_verified)
    <span class="verified-badge" title="Vendeur vérifié par E-Shop SN" aria-label="Vendeur vérifié"><i class="bi bi-patch-check-fill"></i>@if($label)<span>Vérifié</span>@endif</span>
@endif
