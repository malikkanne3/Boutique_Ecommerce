<?php
namespace App\Http\Controllers;

use App\Models\Notification;
use App\Models\PushSubscription;
use App\Services\Notifier;
use App\Support\WebPush;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class PushController extends Controller
{
    /** Enregistre le téléphone (abonnement push) de l'utilisateur connecté. */
    public function subscribe(Request $request)
    {
        $data = $request->validate(['endpoint' => ['required', 'string', 'max:2000', 'starts_with:https://']]);
        $hash = hash('sha256', $data['endpoint']);

        PushSubscription::updateOrCreate(
            ['endpoint_hash' => $hash],
            ['user_id' => auth()->id(), 'endpoint' => $data['endpoint'], 'user_agent' => mb_substr((string) $request->userAgent(), 0, 255)]
        );

        // Choix mémorisé : plus besoin de redemander à chaque connexion
        if ($request->boolean('explicit') && Schema::hasColumn('users', 'push_pref')) {
            auth()->user()->forceFill(['push_pref' => 'on'])->saveQuietly();
        }

        return response()->json(['ok' => true]);
    }

    public function unsubscribe(Request $request)
    {
        $data = $request->validate(['endpoint' => ['required', 'string', 'max:2000']]);
        PushSubscription::where('user_id', auth()->id())->where('endpoint_hash', hash('sha256', $data['endpoint']))->delete();
        if (Schema::hasColumn('users', 'push_pref')) {
            auth()->user()->forceFill(['push_pref' => 'off'])->saveQuietly();   // désactivation volontaire : on ne le redemande plus
        }

        return response()->json(['ok' => true]);
    }

    /**
     * Appelé par le service worker quand un push arrive : renvoie le texte de la (ou des) nouvelle(s) notification(s)
     * pas encore poussée(s), puis les marque comme poussées.
     */
    public function pending()
    {
        $items = Notification::where('user_id', auth()->id())
            ->whereNull('pushed_at')->where('is_read', false)
            ->where('updated_at', '>=', now()->subMinutes(30))
            ->latest('updated_at')->take(5)->get();

        if ($items->isEmpty()) {
            return response()->json(['title' => 'E-Shop SN', 'body' => 'Nouvelle activité sur votre compte.', 'url' => url('/notifications')]);
        }

        Notification::whereIn('id', $items->pluck('id'))->update(['pushed_at' => now()]);

        $first = $items->first();
        $extra = $items->count() - 1;

        return response()->json([
            'title' => $first->title,
            'body'  => \Illuminate\Support\Str::limit((string) $first->body, 140) . ($extra > 0 ? " (+{$extra} autre" . ($extra > 1 ? 's' : '') . ')' : ''),
            'url'   => $first->link ? (str_starts_with($first->link, 'http') ? $first->link : url($first->link)) : url('/notifications'),
            'icon'  => asset('images/pwa/' . (auth()->user()?->role ?: 'client') . '-192.png'),
        ]);
    }

    /** Page de diagnostic : vérifie chaque maillon de la chaîne (serveur, navigateur, abonnement, envoi). */
    public function diagnostic()
    {
        $user = auth()->user();
        $key  = WebPush::publicKey();
        $hasTable = Schema::hasTable('push_subscriptions');
        $subs = $hasTable ? PushSubscription::where('user_id', $user->id)->get() : collect();

        $server = [
            ['OpenSSL activé', extension_loaded('openssl'), extension_loaded('openssl') ? null : 'Activez extension=openssl dans php.ini.'],
            ['Clé de sécurité (VAPID) créée', $key !== null, $key !== null ? null : (WebPush::lastError() ?: 'Création impossible.')],
            ['Extension cURL activée', extension_loaded('curl'), extension_loaded('curl') ? null : 'Activez extension=curl dans php.ini.'],
            ['Tables de la base à jour (migrate)', $hasTable && Schema::hasColumn('notifications', 'pushed_at'), $hasTable ? null : 'Lancez : php artisan migrate'],
            ['Site ouvert en HTTPS', request()->secure(), request()->secure() ? null : 'Les notifications exigent https:// (ou localhost).'],
            ['Téléphone enregistré sur le serveur', $subs->isNotEmpty(), $subs->isNotEmpty() ? $subs->count() . ' appareil(s)' : 'Aucun : cliquez sur « Activer les notifications » depuis le téléphone.'],
        ];

        return view('push.diagnostic', [
            'server'     => $server,
            'key'        => $key,
            'serverHash' => $subs->map(fn ($s) => $s->endpoint_hash)->values(),
            'serverTime' => now()->timestamp,
            'caInfo'     => ini_get('curl.cainfo') ?: (ini_get('openssl.cafile') ?: 'non défini'),
        ]);
    }

    /** Envoie une notification de test à tous les appareils du compte et renvoie la réponse des services Google/Apple/Mozilla. */
    public function test()
    {
        $user = auth()->user();
        $subs = Schema::hasTable('push_subscriptions') ? PushSubscription::where('user_id', $user->id)->get() : collect();

        if ($subs->isEmpty()) {
            return response()->json(['ok' => false, 'message' => 'Aucun appareil enregistré pour votre compte sur le serveur. Cliquez d\'abord sur « Activer les notifications ».', 'results' => []]);
        }

        Notifier::notify($user->id, '🔔 Test de notification', 'Si vous voyez ce message, les notifications fonctionnent !', 'bell', 'success', '/push/diagnostic', null, false);
        $results = $subs->map(fn ($s) => WebPush::sendDetailed($s))->values()->all();
        $ok = collect($results)->contains(fn ($r) => $r['code'] >= 200 && $r['code'] < 300);

        return response()->json(['ok' => $ok, 'results' => $results]);
    }
}
