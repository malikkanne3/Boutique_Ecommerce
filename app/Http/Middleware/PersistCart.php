<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

/**
 * Panier persistant : pour un utilisateur connecté, le panier (gardé en session pour aller vite) est enregistré en base.
 *  - à la connexion : le panier enregistré est rechargé et fusionné avec les articles ajoutés avant de se connecter ;
 *  - à chaque modification : il est enregistré ;
 *  - à la déconnexion : la session est vidée mais le panier enregistré reste, et revient à la prochaine connexion.
 */
class PersistCart
{
    public function handle(Request $request, Closure $next): Response
    {
        if (($user = $request->user()) && $request->hasSession() && $this->enabled()) {
            $session = $request->session();
            if ($session->get('cart_loaded_for') !== $user->id) {
                $saved = $this->load($user->id);
                $session->put('cart', $this->merge($saved, (array) $session->get('cart', [])));
                $session->put('cart_loaded_for', $user->id);
                $session->put('cart_hash', md5(json_encode($saved)));   // si la fusion a ajouté des articles, ils seront enregistrés plus bas
            }
        }

        $response = $next($request);

        // Relance des paniers abandonnés sans tâche cron : déclenchée après l'envoi de la réponse, au plus toutes les 30 minutes
        app()->terminating(fn () => \App\Services\AbandonedCart::runIfDue());

        // Après le traitement : enregistrer si le panier a changé (après une déconnexion, $request->user() est vide : on ne touche à rien)
        if (($user = $request->user()) && $request->hasSession() && $this->enabled()) {
            $session = $request->session();
            if ($session->get('cart_loaded_for') === $user->id) {
                $cart = (array) $session->get('cart', []);
                $hash = md5(json_encode($cart));
                if ($hash !== $session->get('cart_hash')) {
                    $this->save($user->id, $cart);
                    $session->put('cart_hash', $hash);
                }
            }
        }

        return $response;
    }

    private function enabled(): bool
    {
        static $ok = null;

        return $ok ??= Schema::hasTable('user_carts');   // tant que « php artisan migrate » n'est pas lancé, rien ne change
    }

    private function load(int $userId): array
    {
        $json = DB::table('user_carts')->where('user_id', $userId)->value('items');
        $data = $json ? json_decode($json, true) : [];

        return is_array($data) ? $data : [];
    }

    private function save(int $userId, array $cart): void
    {
        if ($cart === []) {
            DB::table('user_carts')->where('user_id', $userId)->delete();

            return;
        }
        DB::table('user_carts')->updateOrInsert(['user_id' => $userId], ['items' => json_encode($cart), 'updated_at' => now()]);
    }

    /** Fusionne le panier enregistré et celui d'avant la connexion (les quantités s'additionnent, plafonnées). */
    private function merge(array $saved, array $guest): array
    {
        $max = \App\Support\Cart::MAX_QTY;
        foreach ($guest as $key => $row) {
            $qty = (int) ($row['quantity'] ?? 1);
            if (isset($saved[$key])) {
                $saved[$key]['quantity'] = min($max, (int) ($saved[$key]['quantity'] ?? 1) + $qty);
            } else {
                $saved[$key] = $row;
            }
        }

        return $saved;
    }
}
