<?php

use App\Http\Controllers\Admin\AdminAnnouncementController;
use App\Http\Controllers\Admin\AdminCategoryController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminReviewController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\DisputeController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\Auth\ForcePasswordController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\Client\ClientDashboardController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GroupController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Livreur\LivreurController;
use App\Http\Controllers\Manage\OrderController as ManageOrderController;
use App\Http\Controllers\Manage\ProductController as ManageProductController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\ShopPageController;
use App\Http\Controllers\Vendeur\VendeurDashboardController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Liens secrets des espaces pro (voir config/portals.php et `php artisan portails:liens`)
|--------------------------------------------------------------------------
*/
$portal = config('portals');

Route::get('/' . $portal['admin'],   [PortalController::class, 'show'])->defaults('role', 'admin')->name('portal.admin');
Route::get('/' . $portal['vendeur'], [PortalController::class, 'show'])->defaults('role', 'vendeur')->name('portal.vendeur');
Route::get('/' . $portal['livreur'], [PortalController::class, 'show'])->defaults('role', 'livreur')->name('portal.livreur');
Route::redirect('/client', '/login');

/*
|--------------------------------------------------------------------------
| PWA : manifeste de l'application installable (le service worker est le fichier public/sw.js)
|--------------------------------------------------------------------------
*/
Route::get('/manifest.webmanifest', function () {
    // Une application par espace : chaque rôle a son nom, son icône aux couleurs de son thème et sa page de départ.
    // Tous les liens sont RELATIFS : ils restent valides quel que soit le domaine (ngrok, hébergeur…) et le schéma http/https,
    // ce qui évite les icônes ou la page de départ « bloquées » qui empêchent l'installation.
    $role = in_array(request('r'), ['admin', 'vendeur', 'livreur'], true) ? request('r') : 'client';
    $base = \App\Support\Pwa::base();                                                      // "/" ou "/ecommerce/public/"
    $P    = fn (string $role, string $suffix = '') => \App\Support\Pwa::rel(\App\Support\Portal::url($role, $suffix));
    $icon = fn (string $f) => \App\Support\Pwa::asset('images/pwa/' . $f);
    $path = fn (string $routeName) => \App\Support\Pwa::rel(route($routeName));

    $apps = [
        'client'  => ['name' => 'E-Shop SN — Marketplace sénégalaise', 'short' => 'E-Shop SN', 'theme' => '#7c3aed', 'bg' => '#faf8ff', 'cat' => ['shopping'],
                      'desc' => 'Achetez auprès de vendeurs locaux et faites-vous livrer rapidement au Sénégal.',
                      'start' => $base . '?source=pwa',
                      'shortcuts' => [['Boutique', $path('shop.index')], ['Mon panier', $path('cart.index')], ['Mes commandes', $path('orders.index')]]],
        'vendeur' => ['name' => 'E-Shop SN Vendeur', 'short' => 'Vendeur', 'theme' => '#0369a1', 'bg' => '#eef6fb', 'cat' => ['business', 'shopping'],
                      'desc' => 'Gérez votre boutique, vos produits et vos commandes E-Shop SN.',
                      'start' => $P('vendeur') . '?source=pwa',
                      'shortcuts' => [['Commandes', $P('vendeur', 'orders')], ['Mes produits', $P('vendeur', 'products')], ['Messages', $path('messages.index')]]],
        'livreur' => ['name' => 'E-Shop SN Livreur', 'short' => 'Livreur', 'theme' => '#e8431f', 'bg' => '#fff4f1', 'cat' => ['business', 'productivity'],
                      'desc' => 'Vos missions de livraison, votre tournée et vos gains E-Shop SN.',
                      'start' => $P('livreur') . '?source=pwa',
                      'shortcuts' => [['Mes missions', $P('livreur', 'dashboard')], ['Mes gains', $P('livreur', 'historique')], ['Messages', $path('messages.index')]]],
        'admin'   => ['name' => 'E-Shop SN Administration', 'short' => 'Admin', 'theme' => '#4f46e5', 'bg' => '#f5f7fc', 'cat' => ['business'],
                      'desc' => 'Administration de la plateforme E-Shop SN.',
                      'start' => $P('admin') . '?source=pwa',
                      'shortcuts' => [['Commandes', $P('admin', 'orders')], ['Utilisateurs', $P('admin', 'users')]]],
    ][$role];

    return response()->json([
        'id'               => $base . '?app=' . $role,                 // identifiant distinct : on peut installer plusieurs espaces
        'name'             => $apps['name'],
        'short_name'       => $apps['short'],
        'description'      => $apps['desc'],
        'start_url'        => $apps['start'],
        'scope'            => $base,
        'display'          => 'standalone',
        'orientation'      => 'portrait-primary',
        'background_color' => $apps['bg'],
        'theme_color'      => $apps['theme'],
        'lang'             => 'fr',
        'dir'              => 'ltr',
        'categories'       => $apps['cat'],
        'prefer_related_applications' => false,
        // Les liens du site s'ouvrent dans l'application installée (Chrome / Edge récents)
        'handle_links'     => 'preferred',
        'launch_handler'   => ['client_mode' => ['navigate-existing', 'auto']],
        'icons'            => [
            ['src' => $icon($role . '-192.png'),          'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
            ['src' => $icon($role . '-512.png'),          'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
            ['src' => $icon($role . '-maskable-512.png'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
        ],
        'shortcuts'        => collect($apps['shortcuts'])->map(fn ($s) => ['name' => $s[0], 'url' => $s[1], 'icons' => [['src' => $icon($role . '-192.png'), 'sizes' => '192x192', 'type' => 'image/png']]])->all(),
    ])->setEncodingOptions(JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
      ->header('Content-Type', 'application/manifest+json; charset=UTF-8')
      ->header('Cache-Control', 'public, max-age=600');
})->name('pwa.manifest');

/*
|--------------------------------------------------------------------------
| Boutique publique
|--------------------------------------------------------------------------
*/
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/shop', [ShopController::class, 'index'])->name('shop.index');
Route::get('/eshop-ai', fn () => view('eshopai'))->name('eshopai');
Route::post('/eshop-ai/message', function (\App\Services\ChatbotService $bot) {
    $data = request()->validate(['message' => 'required|string|max:200']);
    return response()->json($bot->reply($data['message'], auth()->user()));
})->middleware('throttle:30,1,t1')->name('eshopai.message');
Route::get('/shop/{product:slug}', [ShopController::class, 'show'])->name('shop.show');
Route::get('/boutique/{seller}', [ShopPageController::class, 'show'])->name('shops.show');

Route::get('/recherche/suggestions', [\App\Http\Controllers\SearchController::class, 'suggest'])->middleware('throttle:90,1,t2')->name('search.suggest');

Route::prefix('cart')->name('cart.')->group(function () {
    Route::get('/',                  [CartController::class, 'index'])->name('index');
    Route::post('/add/{product}',    [CartController::class, 'add'])->name('add');
    Route::post('/update/{product}', [CartController::class, 'update'])->name('update');
    Route::post('/remove/{product}', [CartController::class, 'remove'])->name('remove');
    Route::post('/clear',            [CartController::class, 'clear'])->name('clear');
});

/*
|--------------------------------------------------------------------------
| Tous les utilisateurs connectés
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/mot-de-passe-provisoire',  [ForcePasswordController::class, 'show'])->name('password.force');
    Route::post('/mot-de-passe-provisoire', [ForcePasswordController::class, 'update'])->name('password.force.update');

    Route::get('/checkout',  [CheckoutController::class, 'index'])->name('checkout.index');
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
    Route::get('/checkout/confirmation', [CheckoutController::class, 'success'])->name('checkout.success');

    Route::get('/my-orders',                 [OrderController::class, 'index'])->name('orders.index');
    Route::get('/my-orders/{order}',         [OrderController::class, 'show'])->name('orders.show');
    Route::post('/my-orders/{order}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');

    Route::get('/my-orders/{order}/position', [OrderController::class, 'position'])->name('orders.position');
    Route::get('/preuves/{order}', [InvoiceController::class, 'proof'])->name('orders.proof');
    Route::post('/my-orders/{order}/reorder', [OrderController::class, 'reorder'])->name('orders.reorder');
    Route::get('/factures/{order}',        [InvoiceController::class, 'invoice'])->name('orders.invoice');
    Route::get('/factures/{order}/pdf',    [InvoiceController::class, 'pdf'])->name('orders.invoice.pdf');
    Route::get('/bons-livraison/{order}',  [InvoiceController::class, 'deliveryNote'])->name('orders.delivery_note');

    Route::post('/produits/{product}/alerte', [\App\Http\Controllers\ProductAlertController::class, 'toggle'])->name('alerts.toggle');

    // Notifications push (abonnement du téléphone + texte des notifications)
    Route::post('/push/subscribe',   [\App\Http\Controllers\PushController::class, 'subscribe'])->name('push.subscribe');
    Route::post('/push/unsubscribe', [\App\Http\Controllers\PushController::class, 'unsubscribe'])->name('push.unsubscribe');
    Route::get('/push/pending',      [\App\Http\Controllers\PushController::class, 'pending'])->name('push.pending');
    Route::get('/push/diagnostic',   [\App\Http\Controllers\PushController::class, 'diagnostic'])->name('push.diagnostic');
    Route::post('/push/test',        [\App\Http\Controllers\PushController::class, 'test'])->name('push.test');

    Route::get('/favoris',                 [FavoriteController::class, 'index'])->name('favorites.index');
    Route::post('/favoris/{product}',      [FavoriteController::class, 'toggle'])->name('favorites.toggle');

    Route::post('/avis/produit/{product}', [ReviewController::class, 'product'])->name('reviews.product');
    Route::post('/avis/vendeur/{seller}',  [ReviewController::class, 'seller'])->name('reviews.seller');
    Route::post('/avis/livreur/{order}',   [ReviewController::class, 'livreur'])->name('reviews.livreur');
    Route::post('/panier/code',   [\App\Http\Controllers\CouponController::class, 'apply'])->middleware('throttle:20,1,t3')->name('coupon.apply');
    Route::delete('/panier/code', [\App\Http\Controllers\CouponController::class, 'remove'])->name('coupon.remove');

    // Questions / réponses sur les produits
    Route::post('/produits/{product}/questions', [\App\Http\Controllers\QuestionController::class, 'store'])->middleware('throttle:6,1,t4')->name('questions.store');
    Route::post('/questions/{question}/reponse', [\App\Http\Controllers\QuestionController::class, 'answer'])->name('questions.answer');
    Route::delete('/questions/{question}',       [\App\Http\Controllers\QuestionController::class, 'destroy'])->name('questions.destroy');
    Route::post('/avis/{review}/reponse',  [ReviewController::class, 'reply'])->name('reviews.reply');

    Route::prefix('litiges')->name('disputes.')->group(function () {
        Route::get('/',                    [DisputeController::class, 'index'])->name('index');
        Route::get('/nouveau/{order}',     [DisputeController::class, 'create'])->name('create');
        Route::post('/nouveau/{order}',    [DisputeController::class, 'store'])->name('store');
        Route::get('/{dispute}',           [DisputeController::class, 'show'])->name('show');
        Route::post('/{dispute}/repondre', [DisputeController::class, 'reply'])->name('reply');
        Route::post('/{dispute}/arbitrage', [DisputeController::class, 'escalate'])->name('escalate');
        Route::post('/{dispute}/cloturer', [DisputeController::class, 'close'])->name('close');
        Route::post('/{dispute}/decision', [DisputeController::class, 'decide'])->name('decide');
        Route::post('/{dispute}/retour',        [DisputeController::class, 'requestReturn'])->name('return');
        Route::post('/{dispute}/retour-recu',   [DisputeController::class, 'confirmReturn'])->name('return.received');
        Route::post('/{dispute}/remboursement', [DisputeController::class, 'approveRefund'])->name('refund.approve');
        Route::post('/{dispute}/rembourse',     [DisputeController::class, 'markRefunded'])->name('refund.done');
        Route::post('/{dispute}/confirmation-client',  [DisputeController::class, 'requestClientConfirm'])->name('confirm.request');
        Route::post('/{dispute}/confirmer-reception',  [DisputeController::class, 'clientConfirm'])->name('confirm.client');
        Route::post('/{dispute}/cloture-admin',        [DisputeController::class, 'adminClose'])->name('close.admin');
    });

    Route::get('/annonces', [AnnouncementController::class, 'index'])->name('announcements.index');

    Route::get('/notifications',                      [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/live', function () {
        if (auth()->user()->role === 'admin' && \Illuminate\Support\Facades\Cache::add('adminix-watch', 1, 300)) {
            rescue(fn () => \App\Services\AdminWatch::run());
        }
        $q = \App\Models\Notification::where('user_id', auth()->id());
        $items = request()->has('after') ? (clone $q)->where('id', '>', (int) request('after'))->orderBy('id')->take(3)->get(['id', 'title', 'body', 'link']) : collect();
        return response()->json(['items' => $items, 'last' => (int) ($items->max('id') ?? (request()->has('after') ? request('after') : $q->max('id')))]);
    })->name('notifications.live');
    Route::post('/notifications/read-all',            [NotificationController::class, 'readAll'])->name('notifications.readAll');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');

    // Présence : signal envoyé chaque minute par le navigateur (« en ligne » = actif depuis moins de 2 min)
    Route::post('/presence/ping', function () {
        auth()->user()->forceFill(['last_active_at' => now()])->saveQuietly();
        return response()->noContent();
    })->middleware('throttle:30,1,t5')->name('presence.ping');

    Route::get('/pj/{kind}/{id}', [MessageController::class, 'attachment'])->where('kind', 'direct|group|dispute')->whereNumber('id')->name('chat.attachment');

    Route::prefix('groupes')->name('groups.')->group(function () {
        Route::get('/nouveau',                    [GroupController::class, 'create'])->name('create');
        Route::post('/',                          [GroupController::class, 'store'])->name('store');
        Route::get('/{group}',                    [GroupController::class, 'show'])->name('show');
        Route::post('/{group}/envoyer',           [GroupController::class, 'send'])->name('send');
        Route::post('/{group}/photo',             [GroupController::class, 'photo'])->name('photo');
        Route::get('/{group}/live',               [GroupController::class, 'poll'])->name('poll');
        Route::post('/{group}/membres',           [GroupController::class, 'addMembers'])->name('members.add');
        Route::delete('/{group}/membres/{user}',  [GroupController::class, 'removeMember'])->name('members.remove');
        Route::post('/{group}/quitter',           [GroupController::class, 'leave'])->name('leave');
        Route::delete('/{group}',                 [GroupController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('messages')->name('messages.')->group(function () {
        Route::post('/transferer', [MessageController::class, 'forward'])->name('forward');
        Route::get('/',        [MessageController::class, 'index'])->name('index');
        Route::get('/liste',   [MessageController::class, 'list'])->name('list');
        Route::get('/{user}/live', [MessageController::class, 'poll'])->name('poll');
        Route::get('/{user}',  [MessageController::class, 'conversation'])->name('conversation');
        Route::post('/{user}', [MessageController::class, 'send'])->name('send');
    });

    // Pas de suppression de compte par l'utilisateur : seul un admin peut supprimer ou désactiver
    Route::get('/profile',   [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
});

/*
|--------------------------------------------------------------------------
| 1) CLIENT
|--------------------------------------------------------------------------
*/
// Calendrier global des tableaux de bord pro (événements propres à chaque rôle)
Route::middleware(['auth', 'role:admin,vendeur,livreur'])->get('/calendrier/evenements', [CalendarController::class, 'events'])->name('calendar.events');

Route::middleware(['auth', 'role:client'])->group(function () {
    Route::get('/mon-espace', [ClientDashboardController::class, 'index'])->name('client.dashboard');
});

/*
|--------------------------------------------------------------------------
| Gestion produits + commandes (partagée Admin / Vendeur)
|--------------------------------------------------------------------------
*/
$manageRoutes = function (bool $isAdmin = false) {
    if ($isAdmin) {
        // L'admin MODÈRE le catalogue : il consulte, bloque/débloque ou supprime. Il ne crée ni ne modifie jamais un produit.
        Route::resource('products', ManageProductController::class)->only(['index', 'destroy']);
        Route::patch('products/{product}/block', [ManageProductController::class, 'block'])->name('products.block');
    } else {
        // Le vendeur gère ses produits : pas de stock chiffré, seulement disponible / en rupture.
        Route::resource('products', ManageProductController::class)->except(['show']);
        Route::patch('products/{product}/toggle', [ManageProductController::class, 'toggle'])->name('products.toggle');
        Route::patch('products/{product}/availability', [ManageProductController::class, 'availability'])->name('products.availability');
        Route::patch('products/{product}/stock',        [ManageProductController::class, 'stock'])->name('products.stock');
    }

    Route::resource('orders', ManageOrderController::class)->only(['index', 'show', 'update']);
};

/*
|--------------------------------------------------------------------------
| 2) VENDEUR (gestionnaire de sa boutique)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:vendeur'])->prefix($portal['vendeur'])->name('vendeur.')->group(function () use ($manageRoutes) {
    Route::get('codes-promo', [\App\Http\Controllers\SellerCouponController::class, 'index'])->name('coupons.index');
    Route::post('codes-promo', [\App\Http\Controllers\SellerCouponController::class, 'store'])->name('coupons.store');
    Route::post('codes-promo/{coupon}/etat', [\App\Http\Controllers\SellerCouponController::class, 'toggle'])->name('coupons.toggle');
    Route::delete('codes-promo/{coupon}', [\App\Http\Controllers\SellerCouponController::class, 'destroy'])->name('coupons.destroy');
    Route::get('/dashboard', [VendeurDashboardController::class, 'index'])->name('dashboard');
    Route::get('/qr', [VendeurDashboardController::class, 'qr'])->name('qr');
    Route::post('/boutique/statut', [VendeurDashboardController::class, 'shopStatus'])->name('shop.status');
    Route::get('/questions', [\App\Http\Controllers\QuestionController::class, 'index'])->name('questions.index');
    Route::get('/import-produits',          [\App\Http\Controllers\Vendeur\ProductImportController::class, 'index'])->name('import.index');
    Route::get('/import-produits/modele',   [\App\Http\Controllers\Vendeur\ProductImportController::class, 'template'])->name('import.template');
    Route::post('/import-produits/apercu',  [\App\Http\Controllers\Vendeur\ProductImportController::class, 'preview'])->middleware('throttle:20,1,t6')->name('import.preview');
    Route::post('/import-produits/valider', [\App\Http\Controllers\Vendeur\ProductImportController::class, 'confirm'])->name('import.confirm');
    Route::get('/livreurs',                [\App\Http\Controllers\Vendeur\VendeurLivreurController::class, 'index'])->name('livreurs.index');
    Route::get('/livreurs/nouveau',        [\App\Http\Controllers\Vendeur\VendeurLivreurController::class, 'create'])->name('livreurs.create');
    Route::post('/livreurs',               [\App\Http\Controllers\Vendeur\VendeurLivreurController::class, 'store'])->name('livreurs.store');
    Route::delete('/livreurs/{livreur}',   [\App\Http\Controllers\Vendeur\VendeurLivreurController::class, 'destroy'])->name('livreurs.destroy');
    Route::get('/statistiques',          [\App\Http\Controllers\Vendeur\VendeurStatsController::class, 'index'])->name('stats');
    Route::get('/statistiques/export',   [\App\Http\Controllers\Vendeur\VendeurStatsController::class, 'export'])->name('stats.export');
    Route::get('/statistiques/imprimer', [\App\Http\Controllers\Vendeur\VendeurStatsController::class, 'print'])->name('stats.print');
    $manageRoutes();
    Route::patch('orders/{order}/note', [ManageOrderController::class, 'note'])->name('orders.note');
});

/*
|--------------------------------------------------------------------------
| 3) LIVREUR
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:livreur'])->prefix($portal['livreur'])->name('livreur.')->group(function () {
    Route::get('/dashboard',  [LivreurController::class, 'index'])->name('dashboard');
    Route::get('/historique', [LivreurController::class, 'history'])->name('history');
    Route::get('/etat',       [LivreurController::class, 'poll'])->name('poll');
    Route::post('/commandes/{order}/accepter', [LivreurController::class, 'accepter'])->name('accepter');
    Route::post('/commandes/{order}/refuser',  [LivreurController::class, 'refuser'])->name('refuser');
    Route::post('/commandes/{order}/livree',   [LivreurController::class, 'livree'])->name('livree');
    Route::post('/commandes/{order}/incident', [LivreurController::class, 'incident'])->name('incident');
    Route::post('/position',                   [LivreurController::class, 'position'])->name('position');
    Route::post('/disponibilite',              [LivreurController::class, 'availability'])->name('availability');
});

/*
|--------------------------------------------------------------------------
| 4) ADMIN (supervision de toute la plateforme)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:admin'])->prefix($portal['admin'])->name('admin.')->group(function () use ($manageRoutes) {
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
    $manageRoutes(true);

    Route::resource('categories', AdminCategoryController::class)->except(['show']);

    Route::resource('users', AdminUserController::class)->only(['index', 'show', 'create', 'store', 'destroy']);
    Route::post('users/{user}/approve',        [AdminUserController::class, 'approve'])->name('users.approve');
    Route::post('users/{user}/reject',         [AdminUserController::class, 'reject'])->name('users.reject');
    Route::post('users/{user}/status',         [AdminUserController::class, 'toggleStatus'])->name('users.status');
    Route::post('users/{user}/reset-password', [AdminUserController::class, 'resetPassword'])->name('users.reset');
    Route::post('users/{user}/role',           [AdminUserController::class, 'changeRole'])->name('users.role');
    Route::post('users/{user}/verify',         [AdminUserController::class, 'verify'])->name('users.verify');

    // Zones de livraison, journal d'activité, sauvegardes
    Route::resource('zones', \App\Http\Controllers\Admin\AdminZoneController::class)->only(['index', 'store', 'update', 'destroy']);

    // Affiches promo de la page d'accueil (Noël, Pâques, Tabaski…)
    Route::resource('coupons', \App\Http\Controllers\Admin\AdminCouponController::class)->except(['show']);
    Route::post('coupons/{coupon}/toggle', [\App\Http\Controllers\Admin\AdminCouponController::class, 'toggle'])->name('coupons.toggle');
    Route::resource('posters', \App\Http\Controllers\Admin\AdminPosterController::class)->except(['show']);
    Route::post('posters/{poster}/toggle', [\App\Http\Controllers\Admin\AdminPosterController::class, 'toggle'])->name('posters.toggle');
    Route::get('/journal', [\App\Http\Controllers\Admin\AdminActivityController::class, 'index'])->name('activity.index');
    Route::get('/sauvegardes',                [\App\Http\Controllers\Admin\AdminBackupController::class, 'index'])->name('backups.index');
    Route::post('/sauvegardes',               [\App\Http\Controllers\Admin\AdminBackupController::class, 'store'])->name('backups.store');
    Route::get('/sauvegardes/{file}',         [\App\Http\Controllers\Admin\AdminBackupController::class, 'download'])->where('file', '[A-Za-z0-9_.\-]+')->name('backups.download');
    Route::delete('/sauvegardes/{file}',      [\App\Http\Controllers\Admin\AdminBackupController::class, 'destroy'])->where('file', '[A-Za-z0-9_.\-]+')->name('backups.destroy');

    // Modération des avis
    Route::get('/avis', [AdminReviewController::class, 'index'])->name('reviews.index');
    Route::patch('/avis/{review}', [AdminReviewController::class, 'toggle'])->name('reviews.toggle');
    Route::delete('/avis/{review}', [AdminReviewController::class, 'destroy'])->name('reviews.destroy');

    // Annonces : l'admin écrit, personne ne peut répondre
    Route::get('/annonces',                  [AdminAnnouncementController::class, 'index'])->name('announcements.index');
    Route::post('/annonces',                 [AdminAnnouncementController::class, 'store'])->name('announcements.store');
    Route::delete('/annonces/{announcement}', [AdminAnnouncementController::class, 'destroy'])->name('announcements.destroy');
});

require __DIR__.'/auth.php';
require __DIR__ . '/certification.php';
require __DIR__ . '/delivery.php';
require __DIR__ . '/support.php';
