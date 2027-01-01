<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'seller_id', 'order_number', 'total_amount', 'status',
        'customer_name', 'customer_email', 'customer_phone',
        'shipping_address', 'livreur_id', 'delivered_at',
        'payment_method', 'payment_status', 'delivery_lat', 'delivery_lng', 'delivery_note',
        'courier_lat', 'courier_lng', 'courier_updated_at', 'delivery_code', 'proof_path',
        'incident_type', 'incident_note', 'incident_at', 'courier_fee', 'seller_note', 'checkout_ref', 'delivery_zone', 'delivery_fee',
        'livreur_rating', 'livreur_comment', 'livreur_rated_at', 'coupon_code', 'discount_amount',
    ];

    protected $casts = [
        'livreur_rated_at' => 'datetime',
        'total_amount' => 'decimal:2',
        'delivered_at' => 'datetime',
        'courier_updated_at' => 'datetime',
        'incident_at' => 'datetime',
    ];

    public const STATUSES = [
        'pending'    => 'En attente',
        'confirmed'  => 'Confirmée',
        'assigned'   => 'Livreur assigné',
        'delivering' => 'En livraison',
        'delivered'  => 'Livrée',
        'problem'    => 'Problème de livraison',
        'cancelled'  => 'Annulée',
    ];

    /** Étapes affichées dans la frise de suivi */
    public const FLOW = ['pending', 'confirmed', 'assigned', 'delivering', 'delivered'];

    public const ACTIVE = ['pending', 'confirmed', 'assigned', 'delivering', 'problem'];

    public const INCIDENTS = [
        'client_unreachable' => 'Client injoignable',
        'address_not_found'  => 'Adresse introuvable',
        'client_absent'      => 'Client absent à la livraison',
        'refused'            => 'Colis refusé par le client',
        'other'              => 'Autre problème',
    ];

    public function disputes() { return $this->hasMany(Dispute::class); }

    /** Autres commandes du même panier (chez d'autres vendeurs). */
    public function siblings()
    {
        return Order::where('checkout_ref', $this->checkout_ref)->where('id', '!=', $this->id);
    }

    public function user()    { return $this->belongsTo(User::class); }
    public function seller()  { return $this->belongsTo(User::class, 'seller_id'); }
    public function livreur() { return $this->belongsTo(User::class, 'livreur_id'); }

    public function products()
    {
        return $this->belongsToMany(Product::class)
            ->withPivot('quantity', 'price', 'variant_id', 'size', 'color')->withTimestamps();
    }

    public function scopeVisibleTo($query, User $user)
    {
        if ($user->isAdmin())   return $query;
        if ($user->isVendeur()) return $query->where('seller_id', $user->id);
        if ($user->isLivreur()) return $query->where('livreur_id', $user->id);
        return $query->where('user_id', $user->id);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    /** Position dans la frise (-1 si annulée) */
    public function getFlowIndexAttribute(): int
    {
        $i = array_search($this->status, self::FLOW, true);
        return $i === false ? -1 : $i;
    }

    public function getIsActiveAttribute(): bool
    {
        return in_array($this->status, self::ACTIVE, true);
    }

    public function getFormattedTotalAttribute(): string
    {
        return number_format($this->total_amount, 0, ',', ' ') . ' FCFA';
    }

    /** Gain du livreur pour cette course : part des frais de livraison (zone) ou, à défaut, le montant fixe. */
    public function getCourierEarningAttribute(): int
    {
        if ((int) $this->delivery_fee > 0) {
            $share = max(0, min(100, (int) config('shop.courier_share_percent', 100)));
            return (int) round((int) $this->delivery_fee * $share / 100);
        }

        return (int) config('shop.courier_fee', 1000);
    }

    /** Montant des articles seuls (le total payé inclut les frais de livraison). */
    public function getItemsTotalAttribute(): float
    {
        return max(0, (float) $this->total_amount - (int) $this->delivery_fee + (int) $this->discount_amount);
    }

    public function getFormattedDeliveryFeeAttribute(): string
    {
        return $this->delivery_fee > 0 ? number_format($this->delivery_fee, 0, ',', ' ') . ' FCFA' : 'Gratuite';
    }

    public function getIncidentLabelAttribute(): ?string
    {
        return $this->incident_type ? (self::INCIDENTS[$this->incident_type] ?? $this->incident_type) : null;
    }

    public function getPaymentLabelAttribute(): string
    {
        return config('shop.payment_methods.' . ($this->payment_method ?: 'cash') . '.label', 'Espèces à la livraison');
    }

    /** Paiement mobile (Wave / Orange Money) à régler via WhatsApp : pas encore payé et commande non annulée. */
    public function getNeedsWhatsappPaymentAttribute(): bool
    {
        return in_array($this->payment_method, ['wave', 'orange_money'], true)
            && ! in_array($this->payment_status, ['paid', 'refunded'], true)
            && $this->status !== 'cancelled';
    }

    /** Numéro WhatsApp qui encaisse : celui du vendeur, sinon celui de la plateforme. */
    public function getWhatsappPayNumberAttribute(): ?string
    {
        $own = $this->seller ? \App\Support\Whatsapp::normalize($this->seller->whatsapp_number) : null;

        return $own ?: \App\Support\Whatsapp::platformNumber();
    }

    /** Lien « Payer via WhatsApp » pour le CLIENT (message déjà rédigé). */
    public function getWhatsappPayUrlAttribute(): ?string
    {
        $text = "Bonjour {$this->seller_name}, je suis {$this->customer_name}.\n"
            . "Je souhaite payer ma commande {$this->order_number} d'un montant de {$this->formatted_total} par {$this->payment_label}.\n"
            . "Pouvez-vous m'envoyer le lien de paiement ? Merci !";

        return \App\Support\Whatsapp::link($this->whatsapp_pay_number, $text);
    }

    /** Lien WhatsApp pour le VENDEUR : écrire au client avec les instructions de paiement. */
    public function getWhatsappCustomerUrlAttribute(): ?string
    {
        $text = "Bonjour {$this->customer_name}, c'est {$this->seller_name}.\n"
            . "Voici le lien pour payer votre commande {$this->order_number} ({$this->formatted_total}) par {$this->payment_label} :\n";

        return \App\Support\Whatsapp::link($this->customer_phone, $text);
    }

    public function getHasExactLocationAttribute(): bool
    {
        return $this->delivery_lat !== null && $this->delivery_lng !== null;
    }

    /** Lien Google Maps : position exacte si connue, sinon l'adresse saisie. */
    public function getMapUrlAttribute(): string
    {
        if ($this->has_exact_location) {
            return 'https://www.google.com/maps/search/?api=1&query=' . $this->delivery_lat . ',' . $this->delivery_lng;
        }
        return 'https://www.google.com/maps/search/?api=1&query=' . urlencode((string) $this->shipping_address);
    }

    public function getSellerNameAttribute(): string
    {
        return $this->seller ? $this->seller->display_name : 'E-Shop SN';
    }

    /** Fichier du logo de la boutique concernée (logo de boutique, sinon photo du vendeur) ; null pour la boutique officielle. */
    public function getShopLogoFileAttribute(): ?string
    {
        $seller = $this->seller;
        $path   = $seller ? ($seller->shop_logo ?: $seller->avatar) : null;
        $file   = $path ? storage_path('app/public/' . ltrim($path, '/')) : null;

        return ($file && is_file($file)) ? $file : null;
    }

    public function getShopLogoUrlAttribute(): ?string
    {
        $seller = $this->seller;
        $path   = $seller ? ($seller->shop_logo ?: $seller->avatar) : null;

        return ($path && $this->shop_logo_file) ? asset('storage/' . ltrim($path, '/')) : null;
    }
}
