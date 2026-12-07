<?php
namespace App\Http\Controllers;

use App\Models\DeliveryZone;
use App\Models\Order;
use App\Services\Notifier;
use App\Support\Cart;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CheckoutController extends Controller
{
    /** Étape 2 : vérification des informations, localisation et mode de paiement. */
    public function index()
    {
        [$items, $total] = Cart::items();
        if ($items->isEmpty()) {
            return redirect()->route('cart.index');
        }

        $groups   = $items->groupBy(fn ($i) => $i->product->seller_id ?? 0);
        $savings  = $items->sum('saved');
        $methods  = collect(config('shop.payment_methods'))->filter(fn ($m) => $m['selectable'] ?? true)->all(); // Wave et Orange Money seulement
        $zones    = DeliveryZone::active()->ordered()->get();

        return view('checkout.index', compact('items', 'total', 'groups', 'savings', 'methods', 'zones'));
    }

    public function store()
    {
        [$items] = Cart::items();
        if ($items->isEmpty()) {
            return redirect()->route('cart.index');
        }

        $data = request()->validate([
            'customer_name'    => 'required|string|max:255',
            'customer_email'   => 'required|email|max:255',
            'customer_phone'   => 'required|string|max:30',
            'shipping_address' => 'nullable|string|max:500',
            'delivery_lat'     => 'nullable|numeric|between:-90,90',
            'delivery_lng'     => 'nullable|numeric|between:-180,180',
            'delivery_note'    => 'nullable|string|max:255',
            'payment_method'   => 'required|in:wave,orange_money', // paiement uniquement par mobile money
            'delivery_zone_id' => 'nullable|integer',
        ]);

        // Zone de livraison : obligatoire dès que l'admin en a défini ; le tarif vient TOUJOURS du serveur
        $zone = null;
        if (DeliveryZone::active()->exists()) {
            $zone = DeliveryZone::active()->find($data['delivery_zone_id'] ?? null);
            if (! $zone) {
                return back()->withInput()->withErrors(['delivery_zone_id' => 'Choisissez votre zone de livraison.']);
            }
        }
        $fee = $zone ? (int) $zone->fee : 0;

        $hasLocation = ($data['delivery_lat'] ?? null) !== null && ($data['delivery_lng'] ?? null) !== null;
        if (empty($data['shipping_address'] ?? null) && ! $hasLocation) {
            return back()->withInput()->withErrors(['shipping_address' => 'Indiquez votre adresse de livraison ou partagez votre position exacte.']);
        }
        if (empty($data['shipping_address'] ?? null)) {
            $data['shipping_address'] = 'Position GPS : ' . $data['delivery_lat'] . ', ' . $data['delivery_lng'];
        }

        // Une commande par vendeur : chacun gère et expédie ses propres produits
        $groups = $items->groupBy(fn ($i) => $i->product->seller_id ?? 0);
        $orders = [];
        $checkoutRef = Str::random(20); // relie les commandes d'un même panier (utile à la messagerie entre vendeurs)

        try {
            DB::transaction(function () use ($groups, $data, &$orders, $checkoutRef, $zone, $fee) {
                foreach ($groups as $sellerKey => $lines) {
                    $order = Order::create([
                        'user_id'          => auth()->id(),
                        'seller_id'        => $sellerKey ?: null,
                        'order_number'     => 'CMD-' . strtoupper(Str::random(8)),
                        'total_amount'     => $lines->sum('subtotal') + $fee,
                        'delivery_zone'    => $zone?->name,
                        'delivery_fee'     => $fee,
                        'status'           => 'pending',
                        'customer_name'    => $data['customer_name'],
                        'customer_email'   => $data['customer_email'],
                        'customer_phone'   => $data['customer_phone'],
                        'shipping_address' => $data['shipping_address'],
                        'delivery_lat'     => $data['delivery_lat'] ?? null,
                        'delivery_lng'     => $data['delivery_lng'] ?? null,
                        'delivery_note'    => $data['delivery_note'] ?? null,
                        'payment_method'   => $data['payment_method'],
                        'payment_status'   => 'pending',
                        'checkout_ref'     => $checkoutRef,
                    ]);

                    foreach ($lines as $line) {
                        $qty = (int) $line->quantity;

                        $order->products()->attach($line->product->id, [
                            'quantity'   => $qty,
                            'price'      => $line->unit_price,
                            'variant_id' => $line->variant ? $line->variant->id : null,
                            'size'       => $line->variant ? $line->variant->size : null,
                            'color'      => $line->variant ? $line->variant->color : null,
                        ]);
                    }
                    $orders[] = $order;
                }
            });
        } catch (\Throwable $e) {
            // Détail technique dans storage/logs/laravel.log ; message neutre pour le client (jamais de SQL à l'écran)
            report($e);
            return redirect()->route('cart.index')
                ->with('error', 'Une erreur est survenue lors de l\'enregistrement de votre commande. Veuillez réessayer dans un instant.');
        }

        session()->forget('cart');
        session()->put('last_orders', collect($orders)->pluck('id')->all());

        $payLabel = config('shop.payment_methods.' . $data['payment_method'] . '.label');

        foreach ($orders as $order) {
            $order->load('seller');
            Notifier::toSellerSide($order, '🛒 Nouvelle commande !', "Commande {$order->order_number} de {$order->customer_name} ({$order->formatted_total}) — {$payLabel}.", 'cart', 'primary', 'order', $order->user_id);
            [$email, $name] = Notifier::sellerEmail($order);
            $first = explode(' ', trim((string) $order->customer_name))[0];
            $orderUrl = url(\App\Support\Portal::path($order->seller_id ? 'vendeur' : 'admin', 'orders/' . $order->id));
            Notifier::mail($email, $name, '🛒 Nouvelle commande - ' . $order->order_number,
                '<h2>Nouvelle commande reçue 🎉</h2>'
                . '<p><strong>' . e($order->customer_name) . '</strong> vient de passer commande chez vous.</p>'
                . \App\Support\MailTemplate::orderSummary($order)
                . \App\Support\MailTemplate::note('Paiement par <b>' . e($payLabel) . '</b> : le client va vous écrire sur WhatsApp pour recevoir votre lien de paiement. Confirmez la commande, puis marquez-la « payée » dès que l\'argent est reçu.', 'info')
                . \App\Support\MailTemplate::button($orderUrl, 'Voir la commande'),
                ['preheader' => "{$order->customer_name} · {$order->formatted_total} · {$payLabel}"]);

            Notifier::notify($order->user_id, '🧾 Commande enregistrée', "Votre commande {$order->order_number} est en attente de confirmation.", 'receipt', 'primary', '/my-orders/' . $order->id);
            Notifier::mail($order->customer_email, $order->customer_name, 'Commande reçue - ' . $order->order_number,
                '<h2>Merci pour votre commande, ' . e($first) . ' !</h2>'
                . '<p>Nous avons bien reçu votre commande. Le vendeur va la confirmer très bientôt.</p>'
                . \App\Support\MailTemplate::orderSummary($order)
                . ($order->needs_whatsapp_payment
                    ? \App\Support\MailTemplate::note('<b>Il reste à régler votre commande</b> par ' . e($payLabel) . '. Appuyez sur le bouton ci-dessous : WhatsApp s\'ouvre avec votre message déjà écrit, le vendeur vous répond avec le lien de paiement.', 'warn')
                        . ($order->whatsapp_pay_url ? \App\Support\MailTemplate::whatsappButton($order->whatsapp_pay_url) : '')
                    : '')
                . \App\Support\MailTemplate::button(url('/my-orders/' . $order->id), 'Suivre ma commande'),
                ['preheader' => "Commande {$order->order_number} · {$order->formatted_total}"]);
        }

        \App\Support\Backup::runIfDue(6); // protège les nouvelles commandes

        return redirect()->route('checkout.success');
    }

    /** Étape 3 : confirmation. */
    public function success()
    {
        $ids = session('last_orders', []);
        if (empty($ids)) {
            return redirect()->route('orders.index');
        }

        $orders = Order::with(['products', 'seller'])->whereIn('id', $ids)->where('user_id', auth()->id())->get();
        if ($orders->isEmpty()) {
            return redirect()->route('orders.index');
        }

        return view('checkout.success', [
            'orders'  => $orders,
            'methods' => config('shop.payment_methods'),
            'wave'    => config('shop.wave_number'),
            'om'      => config('shop.orange_money_number'),
        ]);
    }
}
