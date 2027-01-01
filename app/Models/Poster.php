<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Affiche promotionnelle affichée sur la page d'accueil (Noël, Pâques, Tabaski, soldes…). */
class Poster extends Model
{
    /** Thèmes prêts à l'emploi : [libellé, couleur 1, couleur 2, couleur du texte, décors, titre suggéré, accroche suggérée, badge suggéré] */
    public const THEMES = [
        'noel'        => ['Noël',                '#7f1d1d', '#16a34a', '#ffffff', ['🎄', '🎁', '⭐', '❄️'], 'Joyeux Noël !', 'Offrez le meilleur à vos proches', '🎅 Spécial Noël'],
        'nouvel_an'   => ['Nouvel An',           '#1e1b4b', '#7c3aed', '#ffffff', ['🎆', '🥂', '✨', '🎉'], 'Bonne année !', 'Que 2027 vous apporte le meilleur', '🎆 Nouvel An'],
        'paques'      => ['Pâques',              '#f59e0b', '#fb7185', '#ffffff', ['🐣', '🥚', '🌷', '🐰'], 'Joyeuses Pâques !', 'Des surprises à croquer', '🐣 Pâques'],
        'tabaski'     => ['Tabaski',             '#065f46', '#d97706', '#ffffff', ['🐑', '🌙', '⭐', '🕌'], 'Bonne fête de Tabaski !', 'Tout pour une fête réussie en famille', '🐑 Tabaski'],
        'korite'      => ['Korité (fin du Ramadan)', '#312e81', '#0d9488', '#ffffff', ['🌙', '✨', '🕌', '🌟'], 'Bonne fête de Korité !', 'Des tenues et cadeaux pour célébrer', '🌙 Korité'],
        'ramadan'     => ['Ramadan',             '#0f172a', '#0e7490', '#ffffff', ['🌙', '⭐', '🕌', '🕯️'], 'Ramadan Kareem', 'Préparez vos soirées de partage', '🌙 Ramadan'],
        'saint_valentin' => ['Saint-Valentin',   '#9f1239', '#f43f5e', '#ffffff', ['❤️', '💐', '🌹', '💝'], 'Saint-Valentin', 'Faites plaisir à celui ou celle que vous aimez', '❤️ Saint-Valentin'],
        'fete_meres'  => ['Fête des mères',      '#be185d', '#f59e0b', '#ffffff', ['💐', '🌸', '❤️', '🎀'], 'Fête des mères', 'Un cadeau pour la reine de la maison', '💐 Fête des mères'],
        'independance'=> ['Fête de l\'Indépendance', '#15803d', '#eab308', '#ffffff', ['🇸🇳', '⭐', '🎉', '🥁'], 'Vive le Sénégal !', 'Célébrons le 4 avril avec le made in Sénégal', '🇸🇳 4 avril'],
        'rentree'     => ['Rentrée des classes', '#1d4ed8', '#06b6d4', '#ffffff', ['📚', '✏️', '🎒', '📐'], 'C\'est la rentrée !', 'Fournitures, sacs, uniformes…', '🎒 Rentrée'],
        'soldes'      => ['Soldes',              '#b91c1c', '#f97316', '#ffffff', ['🏷️', '🔥', '💥', '🛍️'], 'Grandes soldes', 'Jusqu\'à -50 % sur une sélection', '🔥 Soldes'],
        'black_friday'=> ['Black Friday',        '#000000', '#374151', '#fde047', ['🖤', '🏷️', '⚡', '🛒'], 'Black Friday', 'Les meilleurs prix de l\'année', '🖤 Black Friday'],
        'custom'      => ['Personnalisé',        '#7c3aed', '#d946ef', '#ffffff', ['✨', '🛍️', '🎉', '⭐'], 'Offre spéciale', 'À découvrir sur E-Shop SN', '✨ Nouveau'],
    ];

    protected $fillable = ['title', 'subtitle', 'badge', 'theme', 'image', 'link_url', 'cta_label', 'starts_at', 'ends_at', 'is_active', 'sort', 'coupon_code', 'show_countdown'];
    protected $casts = ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'is_active' => 'boolean', 'show_countdown' => 'boolean'];

    /** Code promo lié à l'affiche (s'il existe et est actif). */
    public function getCouponAttribute(): ?Coupon
    {
        if (! $this->coupon_code || ! \Illuminate\Support\Facades\Schema::hasTable('coupons')) {
            return null;
        }
        $c = Coupon::findByCode($this->coupon_code);

        return ($c && $c->status === 'live') ? $c : null;
    }

    /** Fin du compte à rebours : fin de l'affiche, sinon fin du code promo. */
    public function getCountdownEndAttribute(): ?\Illuminate\Support\Carbon
    {
        if (! $this->show_countdown) {
            return null;
        }

        return $this->ends_at ?: optional($this->coupon)->ends_at;
    }

    /** Affiches visibles maintenant : actives, dans leur période. */
    public function scopeLive($q)
    {
        return $q->where('is_active', true)
            ->where(fn ($w) => $w->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($w) => $w->whereNull('ends_at')->orWhere('ends_at', '>=', now()))
            ->orderBy('sort')->orderByDesc('id');
    }

    public function getThemeDataAttribute(): array
    {
        return self::THEMES[$this->theme] ?? self::THEMES['custom'];
    }

    public function getImageUrlAttribute(): ?string
    {
        return $this->image ? asset('storage/' . $this->image) : null;
    }

    /** Lien d'affiche : chemin du site (« /boutique ») ou adresse complète. */
    public function getHrefAttribute(): ?string
    {
        $u = trim((string) $this->link_url);
        if ($u === '') {
            return null;
        }

        return preg_match('#^https?://#i', $u) ? $u : url('/' . ltrim($u, '/'));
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

        return 'live';
    }
}
