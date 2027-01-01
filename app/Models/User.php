<?php
namespace App\Models;

use App\Services\Notifier;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROLES = [
        'client'  => 'Client',
        'vendeur' => 'Vendeur',
        'livreur' => 'Livreur',
        'admin'   => 'Administrateur',
    ];

    /** Rôles qu'un administrateur peut attribuer : jamais « client » (un client crée lui-même son compte). */
    public const ASSIGNABLE_ROLES = ['vendeur', 'livreur', 'admin'];

    public const STATUSES = [
        'active'    => 'Actif',
        'pending'   => 'À valider',
        'suspended' => 'Désactivé',
        'rejected'  => 'Refusé',
    ];

    protected $fillable = [
        'name', 'email', 'password', 'role', 'phone', 'whatsapp_number', 'is_verified', 'verified_at', 'shop_name', 'address',
        'status', 'created_by', 'must_change_password',
        'avatar', 'shop_logo', 'address_lat', 'address_lng',
        'is_available', 'last_lat', 'last_lng', 'last_seen_at',
        'shop_banner', 'shop_description', 'shop_hours', 'vacation_mode', 'vacation_until', 'vacation_message', 'shop_override', 'shop_location', 'shop_lat', 'shop_lng', 'city',
    ];
    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at'    => 'datetime',
            'password'             => 'hashed',
            'must_change_password' => 'boolean',
            'is_available'         => 'boolean',
            'vacation_mode'        => 'boolean',
            'vacation_until'       => 'date',
            'last_seen_at'         => 'datetime',
            'last_active_at'       => 'datetime',
            'shop_hours'           => 'array',
            'is_verified'          => 'boolean',
            'verified_at'          => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // Un vendeur supprimé ne laisse pas de produits/commandes orphelins
        static::deleting(function (User $user) {
            Product::withTrashed()->where('seller_id', $user->id)->update(['seller_id' => null]);
            Order::where('seller_id', $user->id)->update(['seller_id' => null]);
        });
    }

    /* ---------- Rôles ---------- */
    public function isAdmin(): bool   { return $this->role === 'admin'; }
    public function isVendeur(): bool { return $this->role === 'vendeur'; }
    public function isLivreur(): bool { return $this->role === 'livreur'; }
    public function isClient(): bool  { return ! in_array($this->role, ['admin', 'vendeur', 'livreur'], true); }

    public function dashboardRoute(): string
    {
        return match ($this->role) {
            'admin'   => 'admin.dashboard',
            'vendeur' => 'vendeur.dashboard',
            'livreur' => 'livreur.dashboard',
            default   => 'client.dashboard',
        };
    }

    public function dashboardUrl(): string
    {
        return route($this->dashboardRoute());
    }

    public function getRoleLabelAttribute(): string
    {
        return self::ROLES[$this->role] ?? 'Client';
    }

    /* ---------- Statut du compte ---------- */
    public function getAccountStatusAttribute(): string
    {
        return $this->status ?? 'active';
    }

    public function isActiveAccount(): bool
    {
        return $this->account_status === 'active';
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->account_status] ?? 'Actif';
    }

    /** Un admin ne peut gérer ni lui-même, ni un admin qu'il n'a pas créé. */
    public function canBeManagedBy(User $admin): bool
    {
        if ($this->id === $admin->id) {
            return false;
        }
        if ($this->isAdmin()) {
            return (int) $this->created_by === (int) $admin->id;
        }
        return true;
    }

    /**
     * Un admin peut changer le rôle de tous les livreurs, de tous les vendeurs et des admins qu'IL a créés.
     * Jamais le sien, jamais celui d'un autre admin (même déjà présent sur la plateforme), jamais celui d'un client.
     */
    public function canChangeRoleBy(User $admin): bool
    {
        if ($this->id === $admin->id) {
            return false;
        }
        return match ($this->role) {
            'livreur', 'vendeur' => true,
            'admin'              => (int) $this->created_by === (int) $admin->id,
            default              => false,
        };
    }

    /** Photo à afficher : photo perso, sinon logo de la boutique (vendeur). */
    public function getPhotoUrlAttribute(): ?string
    {
        $path = $this->avatar ?: ($this->isVendeur() ? $this->shop_logo : null);
        return $path ? asset('storage/' . $path) : null;
    }

    /* ---------- Page boutique ---------- */
    public const DAYS = [1 => 'Lundi', 2 => 'Mardi', 3 => 'Mercredi', 4 => 'Jeudi', 5 => 'Vendredi', 6 => 'Samedi', 7 => 'Dimanche'];

    public function getShopBannerUrlAttribute(): ?string
    {
        return $this->shop_banner ? asset('storage/' . $this->shop_banner) : null;
    }

    public function getShopLogoUrlAttribute(): ?string
    {
        return $this->shop_logo ? asset('storage/' . $this->shop_logo) : null;
    }

    public function getShopUrlAttribute(): string
    {
        return route('shops.show', $this);
    }

    /** Horaires par jour (1 = lundi … 7 = dimanche) avec valeurs par défaut. */
    public function hoursForDay(int $day): array
    {
        $h = ($this->shop_hours ?? [])[$day] ?? null;
        return [
            'closed' => (bool) ($h['closed'] ?? false),
            'open'   => $h['open'] ?? '08:00',
            'close'  => $h['close'] ?? '19:00',
        ];
    }

    public function getHasHoursAttribute(): bool
    {
        return ! empty($this->shop_hours);
    }

    /** Boutique ouverte maintenant ? (null = horaires non renseignés). Le choix manuel du vendeur prime sur les horaires. */
    public function isOpenNow(): ?bool
    {
        if ($this->on_vacation || $this->shop_override === 'closed') {
            return false;
        }
        if ($this->shop_override === 'open') {
            return true;
        }
        if (! $this->has_hours) {
            return null;
        }
        $h = $this->hoursForDay((int) now()->dayOfWeekIso);
        if ($h['closed']) {
            return false;
        }
        $t = now()->format('H:i');
        return $t >= $h['open'] && $t <= $h['close'];
    }

    /** Note moyenne donnée par les clients à ce livreur : ['avg' => 4.6|null, 'count' => 12]. */
    public function getLivreurRatingAttribute(): array
    {
        if (! $this->isLivreur()) {
            return ['avg' => null, 'count' => 0];
        }
        $row = \App\Models\Order::where('livreur_id', $this->id)->whereNotNull('livreur_rating')
            ->selectRaw('AVG(livreur_rating) as a, COUNT(*) as c')->first();

        return ['avg' => $row && $row->c ? round((float) $row->a, 1) : null, 'count' => (int) ($row->c ?? 0)];
    }

    /** La boutique a une localisation (texte et/ou position exacte). */
    public function getHasShopLocationAttribute(): bool
    {
        return $this->isVendeur() && (filled($this->shop_location) || ($this->shop_lat !== null && $this->shop_lng !== null));
    }

    /** Lien « Voir sur la carte » : position exacte si connue, sinon recherche du texte saisi. */
    public function getShopMapUrlAttribute(): ?string
    {
        if ($this->shop_lat !== null && $this->shop_lng !== null) {
            return 'https://www.google.com/maps?q=' . (float) $this->shop_lat . ',' . (float) $this->shop_lng;
        }

        return filled($this->shop_location) ? 'https://www.google.com/maps/search/?api=1&query=' . urlencode((string) $this->shop_location) : null;
    }

    /** Le vendeur a fermé sa boutique lui-même (bouton « Fermer maintenant ») : plus de commande possible. */
    public function getIsShopClosedByOwnerAttribute(): bool
    {
        return $this->isVendeur() && $this->shop_override === 'closed';
    }

    /** Prochaine ouverture selon les horaires (« aujourd'hui à 08:00 », « demain à 08:00 », « lundi à 08:00 »). */
    public function nextOpeningLabel(): ?string
    {
        if (! $this->has_hours) {
            return null;
        }
        for ($i = 0; $i < 8; $i++) {
            $d = now()->addDays($i);
            $h = $this->hoursForDay((int) $d->dayOfWeekIso);
            if ($h['closed'] || ($i === 0 && now()->format('H:i') >= $h['open'])) {
                continue;
            }
            $when = $i === 0 ? "aujourd'hui" : ($i === 1 ? 'demain' : mb_strtolower(self::DAYS[(int) $d->dayOfWeekIso]));
            return $when . ' à ' . $h['open'];
        }
        return null;
    }

    /**
     * État d'affichage de la boutique : ['state' => open|closed|vacation, 'label', 'icon', 'tone' => ok|bad, 'detail'].
     * Ouvert = vert, fermé / vacances = rouge.
     */
    public function getShopStatusAttribute(): array
    {
        if ($this->on_vacation) {
            $until = $this->vacation_until ? ' jusqu\'au ' . $this->vacation_until->format('d/m/Y') : '';
            return ['state' => 'vacation', 'label' => 'Fermé', 'icon' => 'umbrella-fill', 'tone' => 'bad', 'detail' => 'En vacances' . $until];
        }
        $open = $this->isOpenNow();
        if ($open === false) {
            if ($this->shop_override === 'closed') {
                return ['state' => 'closed', 'label' => 'Fermé', 'icon' => 'door-closed-fill', 'tone' => 'bad', 'detail' => 'Fermée par le vendeur'];
            }
            $next = $this->nextOpeningLabel();
            return ['state' => 'closed', 'label' => 'Fermé', 'icon' => 'door-closed-fill', 'tone' => 'bad', 'detail' => $next ? 'Ouvre ' . $next : 'Fermée actuellement'];
        }
        $detail = 'Commandes acceptées';
        if ($open === true && $this->shop_override !== 'open' && $this->has_hours) {
            $detail = 'Ferme à ' . $this->hoursForDay((int) now()->dayOfWeekIso)['close'];
        }
        return ['state' => 'open', 'label' => 'Ouvert', 'icon' => 'door-open-fill', 'tone' => 'ok', 'detail' => $detail];
    }

    /* ---------- Présence (en ligne / dernière connexion) ---------- */
    /** En ligne : activité dans les ~2 minutes (le navigateur envoie un signal toutes les minutes). */
    public function getIsOnlineAttribute(): bool
    {
        return $this->last_active_at && $this->last_active_at->gt(now()->subSeconds(150));
    }

    /** « En ligne », « Vu aujourd'hui à 14:32 », « Vu hier à 09:10 », « Vu lundi à 10:00 », « Vu le 03/12/2026 ». */
    public function getLastSeenLabelAttribute(): string
    {
        if ($this->is_online) {
            return 'En ligne';
        }
        $t = $this->last_active_at;
        if (! $t) {
            return 'Hors ligne';
        }
        if ($t->isToday()) {
            return 'Vu aujourd\'hui à ' . $t->format('H:i');
        }
        if ($t->isYesterday()) {
            return 'Vu hier à ' . $t->format('H:i');
        }
        if ($t->gt(now()->subDays(6))) {
            return 'Vu ' . mb_strtolower(self::DAYS[(int) $t->dayOfWeekIso]) . ' à ' . $t->format('H:i');
        }
        return 'Vu le ' . $t->format('d/m/Y');
    }

    public function getOnVacationAttribute(): bool
    {
        if (! $this->vacation_mode) {
            return false;
        }
        return ! ($this->vacation_until && $this->vacation_until->lt(today()));
    }

    public function getInitialAttribute(): string
    {
        return mb_strtoupper(mb_substr($this->name ?? '?', 0, 1));
    }

    public function getDisplayNameAttribute(): string
    {
        return ($this->isVendeur() && $this->shop_name) ? $this->shop_name : $this->name;
    }

    /* ---------- Relations ---------- */
    public function orders()       { return $this->hasMany(Order::class); }
    public function products()     { return $this->hasMany(Product::class, 'seller_id'); }
    public function sellerOrders() { return $this->hasMany(Order::class, 'seller_id'); }
    public function deliveries()   { return $this->hasMany(Order::class, 'livreur_id'); }

    public function notifications()
    {
        return $this->hasMany(\App\Models\Notification::class);
    }

    public function sentMessages()     { return $this->hasMany(Message::class, 'sender_id'); }
    public function receivedMessages() { return $this->hasMany(Message::class, 'receiver_id'); }

    public function unreadNotificationsCount(): int
    {
        return $this->notifications()->where('is_read', false)->count();
    }

    public function chatGroups()
    {
        return $this->belongsToMany(ChatGroup::class, 'chat_group_members', 'user_id', 'group_id')
            ->withPivot('last_read_at')->withTimestamps();
    }

    protected ?int $unreadMessagesMemo = null;

    /** Messages directs non lus + messages de groupes non lus. */
    public function unreadMessagesCount(): int
    {
        if ($this->unreadMessagesMemo !== null) {
            return $this->unreadMessagesMemo;
        }

        $count = $this->receivedMessages()->where('is_read', false)->count();
        foreach ($this->chatGroups()->get() as $group) {
            $count += $group->unreadFor($this);
        }

        return $this->unreadMessagesMemo = $count;
    }

    /* ---------- Mot de passe oublié (envoyé par l'API Brevo) ---------- */
    public function sendPasswordResetNotification($token): void
    {
        $url = route('password.reset', ['token' => $token, 'email' => $this->email]);

        Notifier::mail($this->email, $this->name, 'Réinitialisation de votre mot de passe',
            '<h2>Mot de passe oublié ?</h2><p>Bonjour ' . e($this->name) . ', cliquez sur le bouton ci-dessous pour choisir un nouveau mot de passe. Ce lien expire dans 60 minutes.</p>'
            . '<p style="text-align:center;margin:26px 0"><a href="' . e($url) . '" style="background:#7c3aed;color:#fff;padding:13px 26px;border-radius:10px;text-decoration:none;font-weight:bold">Choisir un nouveau mot de passe</a></p>'
            . '<p style="font-size:12px;color:#888">Si vous n\'êtes pas à l\'origine de cette demande, ignorez simplement ce message.</p>');
    }

    /* ---------- Messagerie : uniquement entre personnes liées par une commande ----------
     * client  <-> vendeur : le client a (ou a eu) une commande chez ce vendeur
     * client  <-> livreur : tant que sa commande est assignée à CE livreur (livraison en cours)
     * vendeur <-> livreur : le livreur est (ou a été) assigné à une commande du vendeur
     * vendeur <-> vendeur : un même panier d'un client concerne leurs deux boutiques
     * admin   : aucune discussion (il envoie des annonces en lecture seule)
     */
    protected ?array $linkedIdsMemo = null;

    /** Identifiants des utilisateurs avec lesquels je peux discuter. */
    public function linkedUserIds(): array
    {
        if ($this->linkedIdsMemo !== null) {
            return $this->linkedIdsMemo;
        }
        if ($this->isAdmin()) {
            return $this->linkedIdsMemo = [];
        }

        $inDelivery = ['assigned', 'delivering', 'problem'];
        $ids = collect();

        if ($this->isLivreur()) {
            $ids = $ids->merge(Order::where('livreur_id', $this->id)->whereNotNull('seller_id')->pluck('seller_id'))   // vendeurs de ses livraisons
                ->merge(Order::where('livreur_id', $this->id)->whereIn('status', $inDelivery)->pluck('user_id'));       // clients en cours de livraison
        } elseif ($this->isVendeur()) {
            $refs = Order::where('seller_id', $this->id)->whereNotNull('checkout_ref')->pluck('checkout_ref')->unique();
            $ids = $ids->merge(Order::where('seller_id', $this->id)->pluck('user_id'))                                  // ses clients
                ->merge(Order::where('seller_id', $this->id)->whereNotNull('livreur_id')->pluck('livreur_id'))         // livreurs de ses commandes
                ->merge($refs->isEmpty() ? [] : Order::whereIn('checkout_ref', $refs)->whereNotNull('seller_id')
                    ->where('seller_id', '!=', $this->id)->pluck('seller_id'));                                        // vendeurs d'un même panier
        } else {
            $ids = $ids->merge(Order::where('user_id', $this->id)->whereNotNull('seller_id')->pluck('seller_id'))      // vendeurs de ses commandes
                ->merge(Order::where('user_id', $this->id)->whereIn('status', $inDelivery)->whereNotNull('livreur_id')->pluck('livreur_id')); // son livreur
        }

        return $this->linkedIdsMemo = $ids->filter()->map(fn ($i) => (int) $i)->reject(fn ($i) => $i === (int) $this->id)->unique()->values()->all();
    }

    public function contactableUsers()
    {
        $ids = $this->linkedUserIds();
        if (empty($ids)) {
            return collect();
        }
        return User::whereIn('id', $ids)->where('status', 'active')->orderBy('name')->get();
    }

    public function canMessage(User $other): bool
    {
        if ($other->id === $this->id || $this->isAdmin() || $other->isAdmin()) {
            return false;
        }
        if ($other->account_status !== 'active') {
            return false;
        }
        return in_array((int) $other->id, $this->linkedUserIds(), true);
    }
}
