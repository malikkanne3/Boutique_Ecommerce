<?php
namespace App\Support;

/** Nom et logo de l'assistant selon le rôle connecté. */
class Bot
{
    public static function name(): string
    {
        return ['vendeur' => 'VendIA', 'livreur' => 'LivIA', 'admin' => 'Adminix'][auth()->user()?->role] ?? 'ShopIA';
    }

    public static function icon(): string
    {
        $role = auth()->user()?->role;
        return asset('images/eshopai' . (in_array($role, ['vendeur', 'livreur', 'admin'], true) ? "-$role" : '') . '.svg') . '?v=ia4';
    }
}
