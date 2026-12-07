<?php
namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductAlert;

class ProductAlertController extends Controller
{
    /** Active ou désactive l'alerte « prévenez-moi » pour le client connecté. */
    public function toggle(Product $product)
    {
        $user = auth()->user();
        abort_unless($user->isClient(), 403, 'Réservé aux clients.');
        abort_unless($product->is_visible, 404);

        $alert = ProductAlert::where('user_id', $user->id)->where('product_id', $product->id)->first();
        if ($alert) {
            $alert->delete();
            return back()->with('success', 'Alerte annulée.');
        }

        if ($product->is_purchasable) {
            return back()->with('error', 'Ce produit est déjà disponible : vous pouvez le commander.');
        }

        ProductAlert::create(['user_id' => $user->id, 'product_id' => $product->id]);
        return back()->with('success', 'C\'est noté ! Vous serez prévenu(e) dès que ce produit sera de nouveau disponible.');
    }
}
