<?php
namespace App\Console\Commands;

use App\Models\PushSubscription;
use App\Models\User;
use App\Support\WebPush;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class PushCheck extends Command
{
    protected $signature = 'push:check {--send= : E-mail d\'un utilisateur à qui envoyer une notification de test}';
    protected $description = 'Diagnostique les notifications push (clés, certificats, abonnements) et envoie un test';

    public function handle(): int
    {
        $ok = fn (bool $b) => $b ? '<info>OK</info>' : '<error>ÉCHEC</error>';

        $this->line('OpenSSL        : ' . $ok(extension_loaded('openssl')));
        $this->line('cURL           : ' . $ok(extension_loaded('curl')));
        $this->line('Certificats    : curl.cainfo = ' . (ini_get('curl.cainfo') ?: 'non défini') . ' | openssl.cafile = ' . (ini_get('openssl.cafile') ?: 'non défini'));

        $key = WebPush::publicKey();
        $this->line('Clé VAPID      : ' . $ok($key !== null) . ($key ? '' : '  → ' . WebPush::lastError()));
        $this->line('Table abonnés  : ' . $ok(Schema::hasTable('push_subscriptions') && Schema::hasColumn('notifications', 'pushed_at')) . '  (sinon : php artisan migrate)');

        if (Schema::hasTable('push_subscriptions')) {
            $n = PushSubscription::count();
            $this->line("Appareils      : {$n} abonné(s) au total");
        }

        if ($email = $this->option('send')) {
            $user = User::where('email', $email)->first();
            if (! $user) {
                $this->error('Utilisateur introuvable.');
                return self::FAILURE;
            }
            $subs = PushSubscription::where('user_id', $user->id)->get();
            if ($subs->isEmpty()) {
                $this->warn('Cet utilisateur n\'a aucun appareil abonné. Il doit cliquer sur « Activer les notifications ».');
                return self::FAILURE;
            }
            \App\Services\Notifier::notify($user->id, '🔔 Test de notification', 'Si vous voyez ce message, les notifications fonctionnent !', 'bell', 'success', '/notifications', null, false);
            foreach ($subs as $s) {
                $r = WebPush::sendDetailed($s);
                $this->line(' → ' . $r['host'] . ' : HTTP ' . $r['code'] . ($r['error'] ? ' — ' . $r['error'] : '') . ($r['body'] ? ' — ' . $r['body'] : ''));
            }
        }

        return self::SUCCESS;
    }
}
