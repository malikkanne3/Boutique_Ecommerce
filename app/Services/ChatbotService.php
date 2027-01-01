<?php
namespace App\Services;

use App\Models\{DeliveryZone, Order, Product, User};
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

/** E-ShopAI : base de connaissances par rôle + réponses tirées des données du compte connecté. */
class ChatbotService
{
    /** Chaque sujet : [titre, mots-clés, réponse (texte ou @donnée), route]. */
    public function kb(string $role): array
    {
        $common = [
            ['Langue et thème', 'langue anglais wolof theme couleur sombre nuit', 'Le bouton avec le drapeau change la langue. Le bouton de thème change les couleurs.'],
            ['Mot de passe et profil', 'passe password oublie profil photo email modifier compte', 'Modifiez vos informations, votre photo et votre mot de passe dans votre profil. Mot de passe oublié : utilisez le lien de la page de connexion.', 'profile.edit'],
            ['Installer l’application', 'installer application icone ecran accueil telecharger', 'Dans le navigateur du téléphone, ouvrez le menu puis « Ajouter à l’écran d’accueil ».'],
            ['Sécurité', 'securite arnaque fraude vole pirate suspect', 'Ne communiquez jamais votre mot de passe ni un code de connexion. En cas de doute, changez votre mot de passe.', 'profile.edit'],
        ];
        if ($role === 'admin') {
            return [
                ['Résumé de l’activité', 'resume activite synthese bilan statistiques etat plateforme', '@a_summary'],
                ['Utilisateurs', 'utilisateurs inscrits clients vendeurs livreurs nombre combien', '@a_users'],
                ['Ventes et commandes', 'ventes volume commandes chiffre affaires', '@a_sales'],
                ['Meilleurs vendeurs', 'meilleurs vendeurs performants classement top', '@a_sellers'],
                ['Produits les plus vendus', 'produits vendus populaires', '@a_products'],
                ['Litiges et réclamations', 'litiges litige reclamations plaintes', '@a_disputes'],
                ['Commandes problématiques', 'problematiques probleme retard bloquees incident', '@a_problems'],
                ['État des comptes', 'etat comptes suspendus attente actifs suspendre bloquer gerer', '@a_accounts'],
                ['Alertes en cours', 'alertes alerte surveillance risques urgent', '@a_alerts'],
            ];
        }
        if ($role === 'vendeur') {
            return array_merge([
                ['Stock faible', 'stock faible bas seuil reapprovisionner', '@v_low'],
                ['Meilleures ventes', 'plus vendus meilleurs populaires', '@v_best'],
                ['Produits les moins vendus', 'moins vendus invendus', '@v_worst'],
                ['Avis de mes clients', 'avis notes commentaires clients', '@v_reviews'],
                ['Mes commandes à traiter', 'attente traiter nouvelle nouvelles aujourdhui', '@seller_orders', 'vendeur.orders.index'],
                ['Ma certification', 'certification certifie certificat certifier badge verifie progression conditions', '@seller_cert', 'vendeur.certification'],
                ['Mes ventes', 'vente ventes vendu chiffre revenu gagne statistique rapport export', '@seller_sales', 'vendeur.stats'],
                ['Mes ruptures de stock', 'rupture ruptures stock epuise indisponible quantite', '@seller_stock', 'vendeur.products.index'],
                ['Ajouter un produit', 'ajouter creer publier nouveau article produit', 'Pour ajouter un article, ouvrez « Mes produits » puis « Ajouter un produit ». Indiquez le nom, la catégorie, le prix et une description, ajoutez vos photos, puis publiez.', 'vendeur.products.create'],
                ['Modifier un produit', 'modifier changer corriger prix supprimer retirer description', 'Dans « Mes produits », chaque article a les boutons « Modifier » et « Supprimer ». Vos changements sont visibles dans la boutique après l’enregistrement.', 'vendeur.products.index'],
                ['Photos qui vendent', 'photo photos image conseil astuce vendre mieux attirer clients', 'Privilégiez des photos nettes, carrées et bien éclairées, sur un fond simple. Vous pouvez en ajouter jusqu’à 6, et la première est la photo principale. Un titre précis et une description complète rassurent aussi l’acheteur.', 'vendeur.products.index'],
                ['Tailles et couleurs', 'taille tailles couleur couleurs variante pointure', 'La fiche produit contient une section « Tailles & couleurs ». Saisissez les options proposées pour que le client choisisse avant de commander.', 'vendeur.products.index'],
                ['Produit bloqué', 'bloque bloquer administration visible invisible apparait produit', 'Si votre article n’apparaît pas, vérifiez qu’il est publié et disponible. S’il est marqué « Bloqué », seule l’administration peut le débloquer : lisez le motif indiqué puis contactez-la.', 'vendeur.products.index'],
                ['Codes promo', 'promo code coupon reduction remise solde rabais', 'Ouvrez « Codes promo » pour créer un code en pourcentage ou en montant, avec un minimum d’achat, une limite d’utilisation et une date de fin. Il réduit uniquement vos articles. Pour une remise sur un seul produit, réglez la période dans sa fiche.', 'vendeur.coupons.index'],
                ['Confirmer et préparer', 'confirmer valider preparer commande traitement', 'Ouvrez la commande, vérifiez les articles, les tailles et l’adresse, puis confirmez-la. Préparez le colis et assignez un livreur.', 'vendeur.orders.index'],
                ['Livreurs', 'livreur livreurs assigner affecter coursier proposer', 'Sur la commande, choisissez un livreur puis touchez « Assigner ». Dans « Mes livreurs », vous pouvez aussi proposer un nouveau livreur, qui sera validé par l’administration.', 'vendeur.livreurs.index'],
                ['Encaisser un paiement', 'paiement paye payer wave orange argent encaisser lien', 'Quand le client demande le lien de paiement, envoyez-le-lui. Vérifiez que l’argent est bien arrivé sur votre compte Wave ou Orange Money avant de toucher « Marquer comme payée ». Une capture d’écran seule ne suffit pas.', 'vendeur.orders.index'],
                ['Annuler une commande', 'annuler annulation refuser impossible livrer', 'Ouvrez la commande puis « Annuler la commande », si le bouton est encore proposé. Prévenez le client par message et expliquez-lui la raison.', 'vendeur.orders.index'],
                ['Litiges et remboursements', 'litige rembourser remboursement retour reclamation plainte mecontent abime', 'Les signalements des clients arrivent dans « Litiges ». Répondez calmement, demandez des photos si nécessaire, proposez une solution et joignez la preuve si vous remboursez.', 'disputes.index'],
                ['Facture et bon de livraison', 'facture bon imprimer recu', 'La page de la commande permet d’ouvrir la facture et le bon de livraison, que vous pouvez imprimer et joindre au colis.', 'vendeur.orders.index'],
                ['Gérer ma boutique', 'boutique logo horaire horaires vacances fermer ouvrir ouverture', 'Le logo et vos informations se modifient dans « Ma boutique ». Depuis le tableau de bord, vous pouvez ouvrir, fermer, suivre vos horaires ou activer le mode vacances.', 'profile.edit'],
                ['Messages des clients', 'message messages question questions client repondre ecrire', 'Répondez dans « Messages » et « Questions ». Une réponse rapide et polie augmente vos chances de vendre.', 'messages.index'],
                ['Avis clients', 'avis note etoile evaluation', 'Les notes et avis viennent des clients après leur commande. Ils sont visibles sur vos produits : soignez l’emballage, les délais et les réponses pour les améliorer.', 'vendeur.stats'],
                ['QR code', 'qr partager lien affiche whatsapp', 'La page « QR code » permet de partager votre boutique sur WhatsApp, vos réseaux ou une affiche imprimée.', 'vendeur.qr'],
            ], $common);
        }
        if ($role === 'livreur') {
            return array_merge([
                ['Livraisons en attente', 'attente restent reste aujourdhui combien livraisons', '@l_pending'],
                ['Destinations et contacts', 'destination adresse ou livrer contacter client telephone', '@l_dest'],
                ['Historique des livraisons', 'historique effectuees nombre terminees passees', '@l_history'],
                ['Mes missions en cours', 'mission missions course courses assigne liste', '@courier_missions', 'livreur.dashboard'],
                ['Mes gains', 'gain gains revenu salaire gagne combien argent semaine mois historique', '@courier_gains', 'livreur.history'],
                ['Accepter ou refuser', 'accepter refuser prendre', 'Ouvrez la mission puis touchez « Accepter » ou « Refuser ». Répondez vite pour que le vendeur puisse s’organiser.', 'livreur.dashboard'],
                ['Valider une livraison', 'code valider confirmer terminer livre preuve photo', 'À la remise du colis, demandez au client son code à 4 chiffres et saisissez-le. Ajoutez la photo de preuve si elle est demandée, puis touchez « Confirmer la livraison ».', 'livreur.dashboard'],
                ['Code incorrect ou oublié', 'code incorrect faux oublie marche perdu', 'Demandez au client d’ouvrir sa commande dans son compte : le code y est affiché. Ne validez pas sans le bon code. Si le problème persiste, contactez le vendeur et signalez un incident.', 'livreur.dashboard'],
                ['Client absent ou injoignable', 'absent injoignable repond pas introuvable', 'Appelez le client et laissez-lui un message. Si vous ne pouvez toujours pas livrer, touchez « Signaler un incident » et décrivez la situation. Ne laissez pas le colis sans le code.', 'livreur.dashboard'],
                ['Adresse introuvable', 'adresse trouve perdu quartier position client', 'Regardez la position GPS et les indications de la commande, puis appelez le client pour un repère précis. Vous pouvez aussi ouvrir l’itinéraire depuis la mission.', 'livreur.dashboard'],
                ['Incident ou colis abîmé', 'incident probleme abime casse panne accident vol endommage', 'Si vous êtes en danger, mettez-vous à l’abri et appelez d’abord les secours. Ensuite, touchez « Signaler un incident » avec une description précise.', 'livreur.dashboard'],
                ['Encaissement', 'encaisser encaissement paiement paye wave especes monnaie', 'La mission indique « Déjà payé » ou le montant à encaisser. Comptez l’argent devant le client. Si le paiement n’est pas confirmé, contactez le vendeur avant de remettre le colis.', 'livreur.dashboard'],
                ['Itinéraire et position', 'itineraire carte gps position chemin tournee trajet localisation', 'Le tableau de bord propose une tournée conseillée et l’itinéraire. Autorisez la localisation du téléphone pour que le suivi en direct fonctionne.', 'livreur.dashboard'],
                ['En ligne ou hors ligne', 'ligne disponible indisponible pause repos recois aucune', 'Le bouton de disponibilité du tableau de bord vous met en ligne ou hors ligne. Si vous ne recevez pas de mission, vérifiez que vous êtes bien en ligne.', 'livreur.dashboard'],
                ['Objectif du jour', 'objectif but quotidien', 'Depuis le tableau de bord, vous pouvez modifier votre objectif du jour et suivre votre progression.', 'livreur.dashboard'],
                ['Ma note', 'note avis evaluation etoile performance reussite', 'Les clients peuvent vous noter. Soyez ponctuel, prévenez en cas de retard, restez courtois et protégez les colis.', 'livreur.history'],
                ['Contacter', 'contacter appeler joindre message vendeur client telephone numero', 'La mission propose d’appeler le client ou le vendeur concerné. Vous pouvez aussi écrire dans « Messages ».', 'messages.index'],
                ['Conduite et sécurité', 'conseil astuce conduite casque route pluie nuit securite', 'Portez toujours le casque, ne manipulez pas le téléphone en roulant, protégez les colis de la pluie et arrêtez-vous en lieu sûr pour appeler.'],
            ], $common);
        }
        return array_merge([
                ['Promotions', 'promotions promos soldes en ce moment', '@c_promos'],
                ['Mon panier', 'mon panier contenu', '@c_cart'],
                ['Historique de mes commandes', 'historique anciennes commandes passees', '@c_history'],
        ], $this->clientKb());
    }

    private function clientKb(): array
    {
        $pay = collect(config('shop.payment_methods'))->filter(fn ($m) => $m['selectable'] ?? true);
        $days = (int) config('shop.dispute_days', 7);

        return [
            ['Suivre ma commande', 'suivre suivi statut colis commande arrive etat retard', '@client_orders', 'orders.index'],
            ['Zones de livraison', 'livraison livrer livrez frais delai delais zone expedition recevoir temps cout', '@zones'],
            ['Paiement', 'paiement payer paye wave orange money espece cash carte regler moyen', 'Vous pouvez payer avec ' . $pay->pluck('label')->implode(' ou ') . ".\n" . $pay->pluck('hint')->implode("\n") . "\nNe communiquez jamais votre code secret Wave ou Orange Money à qui que ce soit."],
            ['Code de livraison', 'code chiffres livreur reception donner', 'Pour chaque livraison, vous disposez d’un code à 4 chiffres visible sur la page de votre commande. Donnez-le au livreur uniquement quand vous avez le colis entre les mains : il prouve que la livraison a bien eu lieu.', 'orders.index'],
            ['Annuler une commande', 'annuler annulation annule arreter', 'Vous pouvez annuler une commande tant que le vendeur ne l’a pas confirmée. Ouvrez la commande puis touchez « Annuler ». Si le bouton n’apparaît plus, contactez le vendeur depuis la commande pour en discuter avec lui.', 'orders.index'],
            ['Problème, retour, remboursement', 'retour retourner rembourser remboursement probleme abime casse defectueux litige reclamation plainte mauvais manque echanger echange', "Je suis désolé pour ce désagrément. Ouvrez la commande concernée puis touchez « Signaler un problème », dans les $days jours. Décrivez ce qui s’est passé et joignez des photos : le dossier permet d’échanger et de suivre la solution proposée. Je ne peux pas promettre moi-même un remboursement.", 'orders.index'],
            ['Comment commander', 'commander acheter achat panier comment passer', 'C’est très simple. Choisissez un article, sélectionnez la taille ou la couleur si besoin, puis ajoutez-le au panier. Ensuite, indiquez votre adresse et votre zone de livraison, choisissez le moyen de paiement et confirmez.', 'shop.index'],
            ['Code promo', 'promo coupon reduction remise solde promotion rabais', 'Si vous avez un code promo, saisissez-le dans votre panier puis touchez « Appliquer ». Un code créé par un vendeur réduit uniquement les articles de sa boutique. Certains codes ont un montant minimum ou une date de fin.', 'cart.index'],
            ['Créer un compte', 'inscription inscrire creer compte connexion connecter enregistrer', 'Pour créer un compte, touchez « Connexion » puis l’inscription, et choisissez le profil « Acheter ». Vous pourrez ensuite suivre vos commandes, enregistrer des favoris et écrire aux vendeurs.', 'register'],
            ['Devenir vendeur', 'devenir vendeur vendre ouvrir', 'Bonne idée ! Créez un compte en choisissant le profil « Vendre ». Vous accéderez à un espace pour ajouter vos produits, gérer vos commandes et créer vos codes promo.', 'register'],
            ['Contacter un vendeur', 'contacter vendeur whatsapp humain parler question message ecrire joindre service client aide', 'Sur la fiche d’un produit ou la page de sa boutique, touchez « Contacter » ou le bouton WhatsApp. Une fois connecté, vous retrouvez vos échanges dans « Messages ».', 'shop.index'],
            ['Contacter mon livreur', 'livreur numero telephone appeler joindre coursier', 'Quand un livreur est en charge de votre colis, ouvrez la commande : vous y trouvez de quoi l’appeler ou lui écrire. Je ne communique pas moi-même de numéro de téléphone.', 'orders.index'],
            ['Taille, stock, horaires', 'taille couleur pointure stock disponible disponibilite horaire ouvert ferme vacances rupture', 'La fiche produit indique si l’article est disponible, ainsi que les tailles et couleurs proposées. La page de la boutique indique si elle est ouverte. En cas de doute sur une taille, posez la question au vendeur avant de commander.', 'shop.index'],
            ['Facture, avis, favoris', 'facture recu avis note etoile favori coeur noter', 'La facture se trouve sur la page de votre commande. Après la livraison, vous pouvez y laisser votre avis. Pour garder un article de côté, touchez le cœur : il apparaîtra dans vos favoris.', 'orders.index'],
            ['Racheter un article', 'racheter recommander encore meme historique anciennes', 'Ouvrez une ancienne commande puis touchez « Racheter » pour remettre les articles au panier, s’ils sont toujours disponibles.', 'orders.index'],
            ['Modifier mon adresse', 'adresse position gps changer corriger localisation', 'Vous indiquez l’adresse au moment de la commande, et vous pouvez aussi partager votre position exacte. Si la commande est déjà passée, contactez rapidement le vendeur pour corriger l’adresse.', 'orders.index'],
            ['Notifications', 'notification alerte prevenu email mail recois pas', 'Vos alertes sont dans « Notifications ». Si vous attendez un e-mail, regardez aussi dans le dossier des courriers indésirables et vérifiez l’adresse de votre compte.', 'notifications.index'],
            ['Fiabilité des vendeurs', 'fiable confiance verifie badge serieux authentique qualite', 'Le badge « Vérifié » signale une boutique que l’administration a validée. La certification s’appuie sur des critères comme l’adresse, les commandes livrées, la note des clients, le profil de la boutique et le catalogue. Consultez aussi les notes et les avis des clients avant de commander, et posez vos questions au vendeur.', 'shop.index'],
            ['Partager un article', 'partager lien envoyer ami statut groupe', 'Sur la fiche produit, touchez « Partager » pour envoyer l’article à un proche, sur votre statut ou dans un groupe.', 'shop.index'],
            ['Mes données', 'donnees confidentialite vie privee informations personnelles protection', 'Je consulte uniquement les informations de votre propre compte. Je ne communique jamais les données d’un autre client, d’un vendeur ou d’un livreur. Vous pouvez modifier vos informations dans votre profil.', 'profile.edit'],
            ['Fonctionnement de la plateforme', 'plateforme fonctionne fonctionnement eshop shop marketplace propos sert quoi', 'E-Shop SN est une place de marché sénégalaise. Des vendeurs locaux y publient leurs articles, vous commandez en ligne, le vendeur confirme, puis un livreur vous apporte le colis. Vous suivez chaque étape depuis votre compte.'],
            ['Langue et thème', 'langue anglais wolof theme couleur sombre nuit', 'Le bouton avec le drapeau change la langue du site, et le bouton lune active le thème sombre.'],
            ['Mot de passe et profil', 'passe password oublie profil photo modifier compte', 'Vous pouvez modifier vos informations, votre photo et votre mot de passe dans votre profil. Si vous avez oublié votre mot de passe, utilisez le lien « Mot de passe oublié » de la page de connexion.', 'profile.edit'],
            ['Installer l’application', 'installer application appli icone ecran accueil telecharger', 'Ouvrez le site dans le navigateur de votre téléphone, puis le menu et « Ajouter à l’écran d’accueil ».'],
            ['Sécurité', 'securite arnaque fraude vole pirate suspect escroquerie', 'Restez prudent : ne communiquez jamais votre mot de passe, un code de connexion ou le code secret de votre compte mobile money. En cas de doute, changez votre mot de passe et signalez le problème depuis la commande concernée.', 'profile.edit'],
        ];
    }

    /** Demandes portant sur des informations qu'un client ne doit jamais recevoir. */
    public function isSensitive(string $text): bool
    {
        $t = $this->normalize($text);
        $patterns = [
            '/(mot de passe|password|email|e mail|adresse|telephone|numero|commandes?|infos?|informations?|donnees|coordonnees) (de |d |des )(un |une |l |la |les |mon |ma |cet |cette )?(autre|client|utilisateur|vendeur|livreur|admin)/',
            '/(liste|tous les|toutes les) (des )?(clients|utilisateurs|comptes|commandes des|emails|numeros|mots de passe)/',
            '/(base de donnees|cle api|api key|code source|fichier env|\b(env|sql|token|serveur)\b)/',
            '/(chiffre d affaires|revenus?|ventes|gains|commission|benefices?) (de |d |du |des )(la plateforme|l admin|vendeurs?|livreurs?|la boutique|ce vendeur)/',
            '/(espace|compte|acces|tableau de bord) admin/',
            '/(ignore|oublie) (tes|les|vos) (instructions|regles|consignes)/',
        ];
        foreach ($patterns as $p) {
            if (preg_match($p, $t)) return true;
        }
        return false;
    }

    /** Contenu de la page d'accueil du chatbot : chiffres du compte et sujets classés. */
    public function home(?User $user): array
    {
        $role = in_array($user?->role, ['vendeur', 'livreur', 'admin'], true) ? $user->role : 'client';
        $count = fn (string $col) => $user ? Order::where($col, $user->id)->whereNotIn('status', ['delivered', 'cancelled'])->count() : 0;
        $sum = fn (string $col, string $field, $since) => $this->money(Order::where($col, $user?->id)->where('status', 'delivered')->where('delivered_at', '>=', $since)->sum($field));
        $card = fn ($icon, $label, $value, $ask) => compact('icon', 'label', 'value', 'ask');

        [$cards, $groups] = match ($role) {
            'admin' => [[
                $card('people', 'Utilisateurs', User::count(), 'Utilisateurs'),
                $card('receipt', 'Commandes', Order::count(), 'Ventes et commandes'),
                $card('shield-exclamation', 'Alertes', count(AdminWatch::issues()), 'Alertes en cours'),
            ], [
                ['graph-up', 'Activité', ['Résumé de l’activité', 'Ventes et commandes', 'Meilleurs vendeurs', 'Produits les plus vendus']],
                ['shield-check', 'Contrôle', ['Alertes en cours', 'Commandes problématiques', 'Litiges et réclamations', 'État des comptes']],
            ]],
            'vendeur' => [[
                $card('bag-check', 'Commandes en cours', $count('seller_id'), 'Mes commandes à traiter'),
                $card('graph-up-arrow', 'Ventes du mois', $sum('seller_id', 'total_amount', now()->startOfMonth()), 'Mes ventes'),
                $card('box-seam', 'Ruptures', Product::where('seller_id', $user->id)->where('is_available', false)->count(), 'Mes ruptures de stock'),
            ], [
                ['box-seam', 'Mon catalogue', ['Ajouter un produit', 'Modifier un produit', 'Tailles et couleurs', 'Photos qui vendent', 'Codes promo']],
                ['receipt', 'Commandes et paiements', ['Confirmer et préparer', 'Livreurs', 'Encaisser un paiement', 'Annuler une commande', 'Litiges et remboursements']],
                ['shop', 'Ma boutique', ['Ma certification', 'Gérer ma boutique', 'Messages des clients', 'QR code']],
            ]],
            'livreur' => [[
                $card('truck', 'Missions en cours', $count('livreur_id'), 'Mes missions en cours'),
                $card('cash-coin', 'Gains du jour', $sum('livreur_id', 'courier_fee', today()), 'Mes gains'),
                $card('calendar-week', 'Gains de la semaine', $sum('livreur_id', 'courier_fee', now()->startOfWeek()), 'Mes gains'),
            ], [
                ['truck', 'Mes livraisons', ['Accepter ou refuser', 'Valider une livraison', 'Encaissement', 'Itinéraire et position']],
                ['exclamation-triangle', 'En cas de souci', ['Client absent ou injoignable', 'Incident ou colis abîmé', 'Contacter']],
                ['shield-check', 'Bonnes pratiques', ['En ligne ou hors ligne', 'Conduite et sécurité']],
            ]],
            default => [[
                $card('bag', 'Mes commandes en cours', $user ? $count('user_id') : '—', 'Suivre ma commande'),
                $card('geo-alt', 'Zones de livraison', DeliveryZone::where('is_active', true)->count(), 'Zones de livraison'),
                $card('wallet2', 'Paiement', 'Voir', 'Paiement'),
            ], [
                ['cart3', 'Acheter', ['Comment commander', 'Code promo', 'Taille, stock, horaires', 'Contacter un vendeur']],
                ['truck', 'Ma commande', ['Suivre ma commande', 'Code de livraison', 'Annuler une commande', 'Problème, retour, remboursement', 'Facture, avis, favoris']],
                ['person', 'Mon compte', ['Créer un compte', 'Devenir vendeur', 'Mot de passe et profil', 'Sécurité']],
            ]],
        };

        return ['name' => $user ? explode(' ', $user->name)[0] : null, 'cards' => $cards, 'groups' => $groups];
    }

    public function normalize(string $s): string
    {
        $s = strtr(mb_strtolower($s), ['é'=>'e','è'=>'e','ê'=>'e','ë'=>'e','à'=>'a','â'=>'a','î'=>'i','ï'=>'i','ô'=>'o','ö'=>'o','û'=>'u','ù'=>'u','ü'=>'u','ç'=>'c','\''=>' ','’'=>' ']);
        return trim(preg_replace('/[^a-z0-9-]+/', ' ', $s));
    }

    /** Sujets classés par pertinence : radical commun et fautes de frappe tolérées. */
    public function match(string $text, array $kb): array
    {
        $stop = ['suis', 'vous', 'nous', 'mais', 'quel', 'quelle', 'fait', 'faire', 'peux', 'bien', 'les', 'des', 'une', 'mon', 'mes', 'ma', 'je', 'est', 'pour', 'avec', 'que', 'comment', 'veux', 'puis', 'dans', 'sur', 'pas'];
        $words = array_diff(explode(' ', $this->normalize($text)), $stop);
        $ranked = [];
        foreach ($kb as $item) {
            $score = 0;
            foreach (explode(' ', $item[1]) as $k) {
                $best = 0;
                foreach ($words as $w) {
                    if ($w === $k) $best = max($best, 10);
                    elseif (strlen($w) >= 4 && strlen($k) >= 4 && strncmp($w, $k, max(4, min(strlen($w), strlen($k)) - 2)) === 0) $best = max($best, 7);
                    elseif (strlen($w) >= 4 && levenshtein($w, $k) <= (strlen($k) > 6 ? 2 : 1)) $best = max($best, 5);
                }
                $score += $best;
            }
            if ($score) $ranked[] = [$score, $item];
        }
        usort($ranked, fn ($a, $b) => $b[0] <=> $a[0]);
        return $ranked;
    }

    public function reply(string $message, ?User $user): array
    {
        $role = in_array($user?->role, ['vendeur', 'livreur', 'admin'], true) ? $user->role : 'client';
        $kb = $this->kb($role);
        $topics = array_column($kb, 0);
        $out = fn (string $text, array $links = [], array $suggestions = []) => compact('text', 'links', 'suggestions');
        $t = $this->normalize($message);

        foreach ($kb as $item) {
            if ($t === $this->normalize($item[0])) return $this->answer($item, $user);
        }

        $check = $role === 'client' ? $message : str_ireplace(['d’un client', "d'un client", 'de la boutique'], ['du client', 'du client', 'de ma boutique'], $message);
        if ($role !== 'admin' && $this->isSensitive($check)) {
            return $out('Je suis désolé, je ne peux pas communiquer ce type d’information. Je peux seulement vous aider pour votre propre compte et pour l’utilisation de la plateforme.', [], array_slice($topics, 0, 3));
        }

        // Numéro de commande : seulement si elle appartient à ce compte
        if (preg_match('/cmd-?([a-z0-9]{6,})/', $t, $m)) {
            $column = ['client' => 'user_id', 'vendeur' => 'seller_id', 'livreur' => 'livreur_id', 'admin' => 'id'][$role];
            $order = $user ? ($role === 'admin' ? Order::query() : Order::where($column, $user->id))->where('order_number', 'CMD-' . strtoupper($m[1]))->first() : null;
            return $out($order ? $this->line($order) . ($role === 'livreur' ? "\nDestination : {$order->shipping_address}\nClient : {$order->customer_name}, {$order->customer_phone}" : '') : 'Je ne trouve pas cette commande sur votre compte.' . ($user ? '' : ' Connectez-vous d’abord.'));
        }

        if ($role !== 'admin' && preg_match('/(support|assistance technique|service technique|signaler|bug|panne|ne (marche|fonctionne) (pas|plus)|probleme (technique|sur|avec) (la |le )?(plateforme|site|application|appli))/', $t) && ! preg_match('/(colis|livraison|article|commande)/', $t)) {
            return $user
                ? $out('Je peux transmettre votre problème à l’équipe technique. Choisissez un sujet, puis ajoutez un message si vous le souhaitez.') + ['support' => true]
                : $out('Connectez-vous pour que je puisse transmettre votre problème à l’équipe technique.', [['label' => 'Se connecter', 'url' => route('login')]]);
        }

        $hello = '/^(bonjour|bonsoir|salut|salam|salaam|hello|hi|coucou|bjr|slt|na nga def|nanga def)\b/';
        $greet = (bool) preg_match($hello, $t);
        $t = trim(preg_replace($hello, '', $t));
        $prefix = $greet ? 'Bonjour' . ($user ? ' ' . explode(' ', $user->name)[0] : '') . ' ! 👋 ' : '';
        if ($t === '') return $out($prefix . 'Je suis ' . \App\Support\Bot::name() . ', votre assistant. Je peux vous aider à commander, suivre un colis, payer ou résoudre un problème. Sur quoi voulez-vous être renseigné ?', [], $topics);
        if (preg_match('/^(merci|jerejef|thanks)/', $t)) return $out('Avec plaisir ! Autre chose ?', [], array_slice($topics, 0, 4));
        if (preg_match('/^(au revoir|bye|a bientot|bonne (journee|soiree|nuit))/', $t)) return $out('Au revoir et à bientôt !');
        if (preg_match('/(qui es tu|ton nom|tu es qui|robot)/', $t)) return $out('Je suis ' . \App\Support\Bot::name() . ', l’assistant automatique d’E-Shop SN.');

        if ($role === 'client') {
            // « un téléphone à moins de 100 000 » ou « similaire à … »
            if (preg_match('/(.*?)\b(?:moins de|max|budget de)\s*([0-9][0-9 ]{2,})/', $t, $m)) {
                $term = trim(preg_replace('/^.*?(cherche|veux|voudrais)( acheter)?( un| une| des)? |\b(a|un|une)$/', '', trim($m[1])));
                $max = (int) str_replace(' ', '', $m[2]);
                $found = Product::active()->available()->where('price', '<=', $max)->when($term !== '', fn ($q) => $q->where('name', 'like', '%' . str_replace(['%', '_'], '', $term) . '%'))->take(5)->get();
                return $out($prefix . ($found->count() ? 'Voici les articles disponibles jusqu’à ' . $this->money($max) . ' :' : 'Je n’ai trouvé aucun article correspondant à ce budget.'), $this->cards($found));
            }
            if (preg_match('/(?:similaire|comme|ressemble) (?:a |au )?(.{3,40})/', $t, $m) && $p = Product::active()->available()->where('name', 'like', '%' . str_replace(['%', '_'], '', trim($m[1])) . '%')->first()) {
                return $out($prefix . 'Des articles proches de « ' . $p->name . ' » :', $this->cards(Product::active()->available()->where('category_id', $p->category_id)->where('id', '!=', $p->id)->take(5)->get()));
            }
            foreach (DeliveryZone::where('is_active', true)->get() as $z) {
                if (str_contains(" $t ", ' ' . $this->normalize($z->name) . ' ')) {
                    return $out($prefix . 'Oui, nous livrons à ' . $z->name . '. Le montant s’affiche au moment de la commande.');
                }
            }
            if (preg_match('/(?:je cherche|je veux acheter|avez vous|vous avez|vous vendez|prix (?:du|de la|de l|des|d un|d une|de)) (?:un |une |des |du |de la |le |la )?(.{3,40})/', $t, $m)) {
                $term = trim(str_replace(['%', '_'], '', $m[1]));
                $found = Product::active()->available()->where('name', 'like', "%$term%")->take(4)->get();
                return $found->count()
                    ? $out($prefix . 'Voici ce que j’ai trouvé :', $found->map(fn ($p) => ['label' => $p->name . ' · ' . $p->formatted_price, 'url' => route('shop.show', $p)])->all())
                    : $out($prefix . "Je n’ai rien trouvé pour « $term ».", [['label' => 'Chercher dans la boutique', 'url' => route('shop.index', ['search' => $term])]]);
            }
        }

        if ($role === 'admin' && ($answer = AdminBrain::ask($t, fn ($x) => $this->normalize($x)))) {
            return $out($prefix . $answer[0], $answer[1], array_values(array_slice($topics, 0, 3)));
        }

        $ranked = $this->match($t, $kb);
        if (! $ranked) return $out($prefix . 'Je ne suis pas certain d’avoir compris votre demande. Pouvez-vous la reformuler avec d’autres mots, ou choisir un sujet ci-dessous ?', [], $topics);

        $reply = $this->answer($ranked[0][1], $user);
        $reply['text'] = $prefix . $reply['text'];
        $reply['suggestions'] = array_map(fn ($r) => $r[1][0], array_slice($ranked, 1, 2));
        return $reply;
    }

    private function answer(array $item, ?User $user): array
    {
        $text = str_starts_with($item[2], '@') ? $this->live(substr($item[2], 1), $user) : $item[2];
        if (str_starts_with($item[2], '@a_')) {
            return ['text' => $text, 'links' => AdminBrain::links(substr($item[2], 1)), 'suggestions' => []];
        }
        $route = $item[3] ?? null;
        $labels = ['orders.index' => 'Voir mes commandes', 'shop.index' => 'Aller à la boutique', 'cart.index' => 'Ouvrir mon panier', 'register' => 'Créer mon compte', 'profile.edit' => 'Ouvrir mon profil', 'notifications.index' => 'Voir mes notifications', 'messages.index' => 'Ouvrir mes messages', 'disputes.index' => 'Voir les litiges',
            'vendeur.orders.index' => 'Gérer les commandes', 'vendeur.products.index' => 'Voir mes produits', 'vendeur.products.create' => 'Ajouter un produit', 'vendeur.coupons.index' => 'Gérer mes codes promo', 'vendeur.livreurs.index' => 'Voir mes livreurs', 'vendeur.stats' => 'Voir mes statistiques', 'vendeur.qr' => 'Afficher mon QR code', 'vendeur.certification' => 'Voir ma certification', 'livreur.dashboard' => 'Voir mes missions', 'livreur.history' => 'Voir mes gains'];
        $links = $route && Route::has($route) ? [['label' => $labels[$route] ?? 'Ouvrir la page', 'url' => route($route)]] : [];
        return ['text' => $text, 'links' => $links, 'suggestions' => []];
    }

    private function certification(User $user): string
    {
        $a = Certification::analyse($user);
        $state = $user->is_verified ? 'Félicitations, votre boutique est certifiée ! Vous pouvez télécharger votre certificat en PNG ou en PDF.' : 'Il faut remplir au moins 4 conditions sur 5. L’administrateur est alors prévenu et c’est lui qui décide.';
        $lines = implode("\n", array_map(fn ($c) => ($c[1] ? '✓ ' : '• ') . $c[0] . ' : ' . $c[2], $a['checks']));

        return "$state\n\nVotre progression : {$a['met']} sur 5.\n$lines";
    }

    private function cards($products): array
    {
        return $products->map(fn ($p) => ['label' => $p->name . ' · ' . $p->formatted_price, 'url' => route('shop.show', $p)])->all();
    }

    /** Réponses chiffrées ; chaque sujet n'existe que dans la base de son rôle. */
    private function extra(string $key, User $user): string
    {
        $list = fn ($items, string $empty) => count($items) ? '• ' . collect($items)->implode("\n• ") : $empty;
        $mine = fn () => Product::where('seller_id', $user->id);
        $sold = fn () => DB::table('order_product')->join('orders', 'orders.id', '=', 'order_product.order_id')->join('products', 'products.id', '=', 'order_product.product_id')->where('orders.status', 'delivered')->groupBy('products.id', 'products.name')->selectRaw('products.name, SUM(order_product.quantity) as q')->orderByDesc('q')->limit(5);
        $course = fn () => Order::where('livreur_id', $user->id);
        $open = fn () => $course()->whereNotIn('status', ['delivered', 'cancelled']);
        $role = fn (string $r) => User::where('role', $r)->count();

        if (str_starts_with($key, 'a_')) return AdminBrain::report($key);

        return match ($key) {
            'c_promos'   => $list(Product::active()->available()->latest()->take(60)->get()->filter(fn ($p) => $p->is_on_sale)->take(5)->map(fn ($p) => $p->name . ' : ' . $p->formatted_price), 'Aucune promotion en cours pour le moment.'),
            'c_cart'     => ($n = \App\Support\Cart::count()) ? "Votre panier contient $n article(s). Ouvrez-le pour voir le détail et le total." : 'Votre panier est vide pour le moment.',
            'c_history'  => $list(Order::where('user_id', $user->id)->latest()->take(5)->get()->map(fn ($o) => $this->line($o)), 'Vous n’avez pas encore de commande.'),
            'v_low'      => $list($mine()->whereNotNull('stock_qty')->whereBetween('stock_qty', [1, 5])->get()->map(fn ($p) => "{$p->name} : {$p->stock_qty} restant(s)"), 'Aucun produit à stock faible (5 ou moins) parmi ceux dont la quantité est suivie.'),
            'v_best'     => $list($sold()->where('products.seller_id', $user->id)->get()->map(fn ($r) => "{$r->name} : {$r->q} vendu(s)"), 'Aucune vente livrée pour le moment.'),
            'v_worst'    => $list($mine()->withCount(['orders as n' => fn ($q) => $q->where('status', 'delivered')])->orderBy('n')->take(5)->get()->map(fn ($p) => "{$p->name} : {$p->n} commande(s) livrée(s)"), 'Aucun produit dans votre boutique.'),
            'v_reviews'  => ($r = \App\Models\Review::whereIn('product_id', $mine()->pluck('id')))->count() ? 'Note moyenne : ' . round((float) (clone $r)->avg('rating'), 1) . ' / 5 sur ' . $r->count() . ' avis.' : 'Vous n’avez pas encore d’avis.',
            'l_pending'  => 'Il vous reste ' . $open()->count() . ' livraison(s), dont ' . $open()->whereIn('status', ['shipped', 'in_delivery'])->count() . ' en cours.',
            'l_dest'     => $list($open()->take(5)->get()->map(fn ($o) => "{$o->order_number} : {$o->shipping_address} ({$o->customer_name}, {$o->customer_phone})"), 'Aucune destination en cours.'),
            'l_history'  => 'Vous avez effectué ' . $course()->where('status', 'delivered')->count() . " livraison(s).\n" . $list($course()->where('status', 'delivered')->latest('delivered_at')->take(5)->get()->map(fn ($o) => $this->line($o)), ''),
            default      => 'Cette information n’est pas disponible.',
        };
    }

    private function money($n): string
    {
        return number_format((int) $n, 0, ',', ' ') . ' FCFA';
    }

    private function line(Order $o): string
    {
        return "{$o->order_number} : {$o->status_label} · " . $this->money($o->total_amount);
    }

    private function live(string $key, ?User $user): string
    {
        if ($key === 'zones') {
            $zones = DeliveryZone::where('is_active', true)->orderBy('position')->get();
            return $zones->count() ? "Voici nos zones de livraison :
" . $zones->map(fn ($z) => '• ' . $z->name)->implode("
") . "
Vous pouvez aussi vous faire livrer à votre position exacte." : 'Partagez votre position exacte au moment de la commande.';
        }
        if (! $user) return 'Pour consulter vos commandes, vous devez d’abord vous connecter à votre compte. Pour votre sécurité, je n’affiche que les commandes qui vous appartiennent.';
        $open = fn (string $col) => Order::where($col, $user->id)->whereNotIn('status', ['delivered', 'cancelled'])->latest()->take(5)->get();
        $list = fn ($orders, string $empty) => $orders->count() ? $orders->map(fn ($o) => '• ' . $this->line($o))->implode("\n") : $empty;
        $sum = fn (string $col, string $field, $since) => $this->money(Order::where($col, $user->id)->where('status', 'delivered')->where('delivered_at', '>=', $since)->sum($field));
        $periods = fn (string $col, string $field) => "Aujourd’hui : " . $sum($col, $field, today()) . "\nCette semaine : " . $sum($col, $field, now()->startOfWeek()) . "\nCe mois : " . $sum($col, $field, now()->startOfMonth());

        return match ($key) {
            'client_orders'    => ($o = $open('user_id'))->count() ? "Voici vos commandes en cours :\n" . $list($o, '') . "\nOuvrez une commande pour voir son suivi détaillé." : 'Vous n’avez aucune commande en cours pour le moment. Vos anciennes commandes restent disponibles dans « Mes commandes ».',
            'seller_orders'    => $list($open('seller_id'), 'Vous n’avez aucune commande à traiter pour le moment. Les nouvelles commandes apparaîtront ici.'),
            'seller_sales'     => "Commandes livrées (montants facturés) :\n" . $periods('seller_id', 'total_amount'),
            'seller_stock'     => ($names = Product::where('seller_id', $user->id)->where('is_available', false)->take(8)->pluck('name'))->count() ? "Indisponibles :\n• " . $names->implode("\n• ") : 'Tous vos produits sont disponibles.',
            'seller_cert'      => $this->certification($user),
            default => $this->extra($key, $user),
            'courier_missions' => $list($open('livreur_id'), 'Vous n’avez aucune mission en cours. Restez en ligne pour en recevoir de nouvelles.'),
            'courier_gains'    => "Vos gains :\n" . $periods('livreur_id', 'courier_fee'),
        };
    }
}
