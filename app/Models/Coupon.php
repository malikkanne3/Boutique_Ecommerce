<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Code promo de la plateforme : « -20 % avec TABASKI26 ». */
class Coupon extends Model
{
    protected $fillable = ['code', 'description', 'type', 'value', 'min_order', 'max_uses', 'uses', 'per_user', 'starts_at', 'ends_at', 'is_active'];
    protected $casts = ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'is_active' => 'boolean'];

    public function usages() { return $this->hasMany(CouponUse::class); }

    /** Total auquel le code s'applique : les seuls articles du vendeur qui l'a créé. */
    public function eligibleTotal($items): int
    {
        return (int) ($this->seller_id ? $items->filter(fn ($i) => (int) $i->product->seller_id === (int) $this->seller_id) : $items)->sum('subtotal');
    }

    public static function normalize(?string $code): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '', (string) $code));
    }

    public static function findByCode(?string $code): ?self
    {
        $code = self::normalize($code);

        return $code === '' ? null : self::where('code', $code)->first();
    }

    public function scopeLive($q)
    {
        return $q->where('is_active', true)
            ->where(fn ($w) => $w->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($w) => $w->whereNull('ends_at')->orWhere('ends_at', '>=', now()));
    }

    /** « -20 % » ou « -2 000 FCFA ». */
    public function getLabelAttribute(): string
    {
        return $this->type === 'percent' ? '-' . (int) $this->value . ' %' : '-' . number_format((int) $this->value, 0, ',', ' ') . ' FCFA';
    }

    public function getStatusAttribute(): string
    {
        if (! $this->is_active) {
            return 'off';
        }
        if ($this->starts_at && $this->starts_at->isFuture()) {
            return 'scheduled';
        }
        if ($this->ends_at && $this->ends_at->isPast()) {
            return 'expired';
        }
        if ($this->max_uses !== null && $this->uses >= $this->max_uses) {
            return 'used_up';
        }

        return 'live';
    }

    /** Réduction (en FCFA) sur un montant d'articles. */
    public function discountFor(int $itemsTotal): int
    {
        $d = $this->type === 'percent' ? (int) floor($itemsTotal * min(100, (int) $this->value) / 100) : (int) $this->value;

        return max(0, min($d, $itemsTotal));
    }

    /** Ce client peut-il utiliser ce code sur ce panier ? Retourne un message d'erreur ou null. */
    public function problemFor(?User $user, int $itemsTotal): ?string
    {
        if (! $this->is_active || ($this->starts_at && $this->starts_at->isFuture())) {
            return 'Ce code promo n\'est pas encore actif.';
        }
        if ($this->ends_at && $this->ends_at->isPast()) {
            return 'Ce code promo a expiré.';
        }
        if ($this->max_uses !== null && $this->uses >= $this->max_uses) {
            return 'Ce code promo a atteint sa limite d\'utilisations.';
        }
        if ($itemsTotal < (int) $this->min_order) {
            return 'Ce code est valable à partir de ' . number_format((int) $this->min_order, 0, ',', ' ') . ' FCFA d\'achats.';
        }
        if ($user && $this->per_user > 0 && $this->usages()->where('user_id', $user->id)->count() >= $this->per_user) {
            return $this->per_user === 1 ? 'Vous avez déjà utilisé ce code promo.' : 'Vous avez atteint le nombre maximal d\'utilisations de ce code.';
        }

        return null;
    }
}
