<?php
namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use App\Services\Notifier;

/** Avis et notes : uniquement après une commande livrée. */
class ReviewController extends Controller
{
    private function deliveredOrder(int $orderId): ?Order
    {
        return Order::where('id', $orderId)->where('user_id', auth()->id())->where('status', 'delivered')->first();
    }

    public function product(Product $product)
    {
        $data = request()->validate([
            'order_id' => 'required|integer',
            'rating'   => 'required|integer|between:1,5',
            'comment'  => 'nullable|string|max:1000',
            'photos'   => 'nullable|array|max:3',
            'photos.*' => 'image|max:6144',
        ], ['photos.max' => 'Vous pouvez joindre 3 photos au maximum.', 'photos.*.image' => 'Les photos doivent être des images (JPG, PNG, WEBP).', 'photos.*.max' => 'Une photo est trop volumineuse (6 Mo maximum).']);

        $order = $this->deliveredOrder((int) $data['order_id']);
        if (! $order || ! $order->products()->where('products.id', $product->id)->exists()) {
            return back()->with('error', 'Vous ne pouvez noter que les produits que vous avez reçus.');
        }

        $review = Review::firstOrNew(['user_id' => auth()->id(), 'product_id' => $product->id]);
        $isNew = ! $review->exists;
        $review->fill(['seller_id' => $product->seller_id, 'order_id' => $order->id, 'rating' => $data['rating'], 'comment' => $data['comment'] ?? null]);
        if (request()->hasFile('photos')) {                       // de nouvelles photos remplacent les anciennes
            foreach ((array) $review->photos as $old) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($old);
            }
            $review->photos = collect(request()->file('photos'))->take(3)->map(fn ($f) => \App\Support\ImageOptimizer::store($f, 'reviews', 'banner'))->filter()->values()->all();
        }
        $review->save();

        if ($isNew && $product->seller_id) {
            Notifier::notify($product->seller_id, '⭐ Nouvel avis', auth()->user()->name . ' a noté « ' . $product->name . ' » : ' . $data['rating'] . '/5.', 'star-fill', 'warning', route('shop.show', $product, false), auth()->id());
        }

        return back()->with('success', 'Merci pour votre avis !');
    }

    public function seller(User $seller)
    {
        abort_unless($seller->isVendeur(), 404);

        $data = request()->validate([
            'order_id' => 'required|integer',
            'rating'   => 'required|integer|between:1,5',
            'comment'  => 'nullable|string|max:1000',
        ]);

        $order = $this->deliveredOrder((int) $data['order_id']);
        if (! $order || (int) $order->seller_id !== $seller->id) {
            return back()->with('error', 'Vous ne pouvez noter que les vendeurs dont vous avez reçu une commande.');
        }

        $review = Review::firstOrNew(['user_id' => auth()->id(), 'seller_id' => $seller->id, 'order_id' => $order->id, 'product_id' => null]);
        $review->fill(['rating' => $data['rating'], 'comment' => $data['comment'] ?? null])->save();

        return back()->with('success', 'Merci d\'avoir noté ce vendeur !');
    }

    /** Le client note le livreur après une livraison (1 à 5 étoiles + commentaire facultatif). */
    public function livreur(Order $order)
    {
        abort_unless((int) $order->user_id === (int) auth()->id(), 403);
        if ($order->status !== 'delivered' || ! $order->livreur_id) {
            return back()->with('error', 'Vous pouvez noter le livreur une fois la commande livrée.');
        }
        $data = request()->validate(['rating' => 'required|integer|between:1,5', 'comment' => 'nullable|string|max:300']);

        $first = $order->livreur_rating === null;
        $order->update(['livreur_rating' => $data['rating'], 'livreur_comment' => $data['comment'] ?? null, 'livreur_rated_at' => now()]);

        if ($first) {
            Notifier::notify($order->livreur_id, '⭐ Un client vous a noté', auth()->user()->name . ' vous a donné ' . $data['rating'] . '/5.', 'star-fill', 'warning', null, auth()->id());
        }

        return back()->with('success', 'Merci d\'avoir noté votre livreur !');
    }

    /** Le vendeur répond publiquement à un avis sur l'un de ses produits. */
    public function reply(Review $review)
    {
        abort_unless((int) $review->seller_id === (int) auth()->id(), 403);

        $data = request()->validate(['reply' => 'required|string|max:1000']);
        $review->update(['reply' => $data['reply']]);

        Notifier::notify($review->user_id, '💬 Le vendeur a répondu à votre avis', mb_strimwidth($data['reply'], 0, 100, '…'), 'chat-quote', 'info', null, auth()->id());

        return back()->with('success', 'Réponse publiée.');
    }
}
