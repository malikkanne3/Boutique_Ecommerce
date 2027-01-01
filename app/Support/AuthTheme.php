<?php
namespace App\Support;

use App\Models\User;

/**
 * Thème des pages d'authentification : chaque espace (vendeur, livreur, admin) garde ses couleurs
 * et son contenu, y compris sur « mot de passe oublié » et « nouveau mot de passe ».
 */
class AuthTheme
{
    public const PRO = ['admin', 'vendeur', 'livreur'];

    /** Contenu du panneau gauche, par espace. */
    public const META = [
        'client' => [
            'icon'     => 'bag-heart',
            'title'    => 'E-Shop SN',
            'badge'    => 'La marketplace sénégalaise',
            'headline' => 'Achetez local, faites-vous livrer vite.',
            'tag'      => 'Des centaines de produits de vendeurs de confiance, livrés jusqu\'à votre porte, avec paiement à la livraison, Wave ou Orange Money.',
            'mobile'   => 'Achetez local, livré chez vous',
            'feats'    => [
                ['shield-check', 'Achats protégés', 'Code de livraison et service de litiges'],
                ['truck', 'Suivi en direct', 'Voyez votre livreur arriver sur la carte'],
                ['wallet2', 'Paiement au choix', 'Espèces, Wave ou Orange Money'],
            ],
            'glass'    => [['bag-check', 'Commande confirmée', 'Votre vendeur prépare le colis', '✓'], ['geo-alt', 'Livreur en route', 'Arrivée estimée dans quelques minutes', '🛵']],
            'note'     => null,
        ],
        'admin' => [
            'icon'     => 'shield-lock-fill',
            'title'    => 'Espace Administrateur',
            'badge'    => 'Accès restreint',
            'headline' => 'Pilotez toute la plateforme.',
            'tag'      => 'Supervisez utilisateurs, commandes et litiges depuis un seul tableau de bord.',
            'mobile'   => 'Espace Administrateur',
            'feats'    => [
                ['people', 'Comptes & validations', 'Approuvez les vendeurs, gérez les livreurs'],
                ['graph-up-arrow', 'Statistiques en direct', 'Ventes, commandes et croissance de la plateforme'],
                ['shield-check', 'Litiges & modération', 'Arbitrez et gardez la place de marché saine'],
            ],
            'glass'    => [['bell', 'Nouvelle demande vendeur', 'À valider par l\'administration', '1'], ['graph-up', 'Activité du jour', 'Commandes en hausse', '+12 %']],
            'note'     => null,
        ],
        'vendeur' => [
            'icon'     => 'shop-window',
            'title'    => 'Espace Vendeur',
            'badge'    => 'Pour les boutiques',
            'headline' => 'Votre boutique, toujours sous contrôle.',
            'tag'      => 'Produits, commandes, livreurs et ventes : tout se gère ici, même depuis votre téléphone.',
            'mobile'   => 'Espace Vendeur',
            'feats'    => [
                ['box-seam', 'Catalogue simple', 'Ajoutez vos produits et gérez leur disponibilité'],
                ['bag-check', 'Commandes en temps réel', 'Confirmez, assignez un livreur, suivez la livraison'],
                ['bar-chart-line', 'Vos chiffres clés', 'Ventes, meilleurs produits et calendrier d\'activité'],
            ],
            'glass'    => [['bag-plus', 'Nouvelle commande reçue', 'Un client vient de commander', 'Nouveau'], ['truck', 'Livraison effectuée', 'Le client a confirmé la réception', '✓']],
            'note'     => 'Votre boutique doit être validée par l\'administration avant votre première connexion.',
        ],
        'livreur' => [
            'icon'     => 'truck',
            'title'    => 'Espace Livreur',
            'badge'    => 'Sur la route',
            'headline' => 'Vos missions, simplement.',
            'tag'      => 'Acceptez vos courses, suivez votre tournée et voyez vos gains grandir jour après jour.',
            'mobile'   => 'Espace Livreur',
            'feats'    => [
                ['bell', 'Alertes de nouvelles missions', 'Soyez prévenu dès qu\'une course vous est assignée'],
                ['signpost-2', 'Tournée & itinéraire', 'Le meilleur ordre de passage et la navigation en un tap'],
                ['wallet2', 'Gains & calendrier', 'Suivez vos revenus par jour, semaine et mois'],
            ],
            'glass'    => [['bell-fill', 'Nouvelle mission', 'Un colis vous attend chez le vendeur', 'À accepter'], ['cash-coin', 'Course terminée', 'Votre gain est comptabilisé', '+ FCFA']],
            'note'     => 'Les comptes livreurs sont créés par l\'administration.',
        ],
    ];

    /**
     * Espace à afficher : null = client (thème violet).
     * Ordre : ?portal=… (lien depuis la page de connexion de l'espace) → utilisateur connecté →
     * propriétaire du lien de réinitialisation reçu par e-mail.
     */
    public static function role(): ?string
    {
        $request = request();

        $portal = $request->input('portal');
        if (in_array($portal, self::PRO, true)) {
            return $portal;
        }

        if ($request->session()->has('2fa.user_id') && $request->routeIs('two-factor.*')) {
            $role = User::whereKey($request->session()->get('2fa.user_id'))->value('role');

            return in_array($role, self::PRO, true) ? $role : 'admin';
        }

        if (auth()->check() && ! auth()->user()->isClient()) {
            return auth()->user()->role;
        }

        if ($request->routeIs('password.reset') && filled($request->query('email'))) {
            $role = User::where('email', (string) $request->query('email'))->value('role');
            if (in_array($role, self::PRO, true)) {
                return $role;
            }
        }

        return null;
    }

    public static function meta(?string $role): array
    {
        return self::META[$role ?: 'client'];
    }

    /** Page de connexion de l'espace (lien secret pour les pros, /login pour les clients). */
    public static function loginUrl(?string $role): string
    {
        return $role ? Portal::url($role) : route('login');
    }
}
