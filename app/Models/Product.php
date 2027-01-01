<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Str;

class Product extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'category_id', 'seller_id', 'name', 'slug', 'description',
        'price', 'image', 'is_active', 'is_available', 'stock_qty',
        'is_blocked', 'blocked_reason', 'blocked_at',
        'discount_percent', 'discount_starts_at', 'discount_ends_at',
        'bulk_min_qty', 'bulk_percent',
    ];

    protected $casts = [
        'is_active'          => 'boolean',
        'is_available'       => 'boolean',
        'is_blocked'         => 'boolean',
        'stock_qty'          => 'integer',
        'blocked_at'         => 'datetime',
        'price'              => 'decimal:2',
        'discount_starts_at' => 'datetime',
        'discount_ends_at'   => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();
        static::creating(function ($product) {
            if (empty($product->slug)) {
                $product->slug = Str::slug($product->name) . '-' . uniqid();
            }
        });
    }

    public function category() { return $this->belongsTo(Category::class); }
    public function seller()   { return $this->belongsTo(User::class, 'seller_id'); }
    public function reviews()  { return $this->hasMany(Review::class)->where('is_hidden', false)->latest(); }
    public function variants() { return $this->hasMany(ProductVariant::class)->orderBy('id'); }
    public function images()   { return $this->hasMany(ProductImage::class)->orderBy('position')->orderBy('id'); }

    public function orders()
    {
        return $this->belongsToMany(Order::class)
            ->withPivot('quantity', 'price', 'variant_id', 'size', 'color')
            ->withTimestamps();
    }

    /* ---------- Scopes ---------- */
    /** Produits visibles : publiés, et dont le vendeur n'est pas en vacances. */
    public function scopeActive($query)
    {
        return $query->where('is_active', true)->where('is_blocked', false)->where(function ($q) {
            $q->whereNull('seller_id')->orWhereIn('seller_id', function ($s) {
                $s->select('id')->from('users')->where(function ($v) {
                    $v->where('vacation_mode', false)->orWhere(function ($w) {
                        $w->whereNotNull('vacation_until')->where('vacation_until', '<', today()->toDateString());
                    });
                });
            });
        });
    }
    /** Produits marqués « disponibles » par leur vendeur (pas de quantité : disponible ou en rupture). */
    public function scopeAvailable($query) { return $query->where('is_available', true); }
    public function scopeByCategory($q, $slug)
    {
        return $q->whereHas('category', fn ($c) => $c->where('slug', $slug));
    }

    /* ---------- Disponibilité (sans stock chiffré) ---------- */
    /** Publié par le vendeur ET non bloqué par l'administration. */
    public function getIsVisibleAttribute(): bool
    {
        return $this->is_active && ! $this->is_blocked;
    }

    /** Au moins une option (taille/couleur) est disponible, ou le produit n'a pas de variantes. */
    public function getHasAvailableOptionAttribute(): bool
    {
        return $this->variants->isEmpty() || $this->variants->contains('is_available', true);
    }

    /** Quantité limitée par le vendeur ? (NULL = illimité) */
    public function getHasStockLimitAttribute(): bool
    {
        return $this->stock_qty !== null;
    }

    /** Quantité épuisée (uniquement si une limite est fixée). */
    public function getIsSoldOutAttribute(): bool
    {
        return $this->stock_qty !== null && (int) $this->stock_qty <= 0;
    }

    /** Quantité maximale commandable d'un coup : la quantité restante si elle est limitée, sinon le plafond du panier. */
    public function getMaxOrderQtyAttribute(): int
    {
        $max = \App\Support\Cart::MAX_QTY;
        return $this->stock_qty !== null ? max(0, min($max, (int) $this->stock_qty)) : $max;
    }

    /** Peut être commandé : visible, marqué disponible, avec une option disponible et de la quantité restante. */
    public function getIsPurchasableAttribute(): bool
    {
        return $this->is_visible && $this->is_available && $this->has_available_option && ! $this->is_sold_out;
    }

    public function getAvailabilityLabelAttribute(): string
    {
        return ($this->is_available && $this->has_available_option && ! $this->is_sold_out) ? 'Disponible' : 'En rupture';
    }

    /** « Plus que 3 » quand il reste peu d'exemplaires (limite fixée par le vendeur). */
    public function getLowStockLabelAttribute(): ?string
    {
        if ($this->stock_qty === null || $this->stock_qty <= 0 || $this->stock_qty > 5) {
            return null;
        }
        return 'Plus que ' . $this->stock_qty . ' en stock';
    }

    /** Retire des exemplaires du stock (opération atomique). false = pas assez. Passe en rupture à 0. */
    public function takeStock(int $qty): bool
    {
        if ($this->stock_qty === null) {
            return true;
        }
        $done = \Illuminate\Support\Facades\DB::table('products')->where('id', $this->id)->where('stock_qty', '>=', $qty)->decrement('stock_qty', $qty);
        if (! $done) {
            return false;
        }
        $left = (int) \Illuminate\Support\Facades\DB::table('products')->where('id', $this->id)->value('stock_qty');
        if ($left <= 0) {
            \Illuminate\Support\Facades\DB::table('products')->where('id', $this->id)->update(['is_available' => false]);
        }
        $this->refresh();
        return true;
    }

    /** Remet des exemplaires en stock (annulation). Un produit épuisé redevient disponible. */
    public function giveBackStock(int $qty): void
    {
        if ($this->stock_qty === null || $qty <= 0) {
            return;
        }
        $wasOut = (int) $this->stock_qty <= 0;
        \Illuminate\Support\Facades\DB::table('products')->where('id', $this->id)->increment('stock_qty', $qty);
        if ($wasOut) {
            \Illuminate\Support\Facades\DB::table('products')->where('id', $this->id)->update(['is_available' => true]);
        }
        $this->refresh();
    }

    /** Variantes (taille/couleur) : listes distinctes pour l'affichage. */
    public function getHasVariantsAttribute(): bool
    {
        return $this->variants->isNotEmpty();
    }

    public function getSizesAttribute()
    {
        return $this->variants->pluck('size')->filter()->unique()->values();
    }

    public function getColorsAttribute()
    {
        return $this->variants->pluck('color')->filter()->unique()->values();
    }

    /* ---------- Prix : réduction sur une période + tarif dégressif ---------- */
    public function getIsOnSaleAttribute(): bool
    {
        if (! $this->discount_percent) {
            return false;
        }
        if ($this->discount_starts_at && now()->lt($this->discount_starts_at)) {
            return false;
        }
        if ($this->discount_ends_at && now()->gt($this->discount_ends_at)) {
            return false;
        }
        return true;
    }

    /** Prix unitaire actuel (réduction appliquée), arrondi au FCFA. */
    public function getCurrentPriceAttribute(): float
    {
        $price = (float) $this->price;
        if ($this->is_on_sale) {
            $price = $price * (100 - (int) $this->discount_percent) / 100;
        }
        return (float) round($price);
    }

    /** Prix unitaire pour une quantité donnée (tarif dégressif). */
    public function priceForQty(int $qty): float
    {
        $price = $this->current_price;
        if ($this->bulk_min_qty && $this->bulk_percent && $qty >= $this->bulk_min_qty) {
            $price = $price * (100 - (int) $this->bulk_percent) / 100;
        }
        return (float) round($price);
    }

    public function getFormattedPriceAttribute(): string
    {
        return number_format($this->current_price, 0, ',', ' ') . ' FCFA';
    }

    public function getFormattedOriginalPriceAttribute(): string
    {
        return number_format((float) $this->price, 0, ',', ' ') . ' FCFA';
    }

    /* ---------- Images ---------- */
    public function getImageUrlAttribute(): string
    {
        if ($this->image && filter_var($this->image, FILTER_VALIDATE_URL)) {
            return $this->image;
        }
        return $this->image
            ? asset('storage/' . $this->image)
            : 'https://images.unsplash.com/photo-1556742049-0cfed4f6a45d?w=400&q=80';
    }

    /** Miniature légère (listes, panier, tableaux) ; à défaut, la photo principale. */
    public function getThumbUrlAttribute(): string
    {
        return \App\Support\ImageOptimizer::thumbUrl($this->image) ?? $this->image_url;
    }

    /** Toutes les photos pour la galerie (photo principale d'abord). */
    public function getGalleryAttribute(): array
    {
        $urls = [$this->image_url];
        foreach ($this->images as $img) {
            if (! in_array($img->url, $urls, true)) {
                $urls[] = $img->url;
            }
        }
        return $urls;
    }

    public function getSellerNameAttribute(): string
    {
        return $this->seller ? $this->seller->display_name : 'E-Shop SN';
    }
}
