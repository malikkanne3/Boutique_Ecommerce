<?php
namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Mail\MailManager;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use App\Support\AuthTheme;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        Paginator::useBootstrapFive();
        \App\Support\LoginGuard::register();
        // Départ du compteur à chaque connexion par mot de passe (pas lors d'une reconnexion automatique)
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Auth\Events\Login::class, function ($e) {
            if (! \Illuminate\Support\Facades\Auth::guard($e->guard)->viaRemember()) {
                \App\Http\Middleware\SessionDeadline::start($e->user, (bool) $e->remember);
            }
        });

        // Thème des pages de connexion / mot de passe : variables disponibles dans le layout ET dans les vues enfants
        // (Blade exécute la vue enfant avant son layout, donc elles ne peuvent pas être définies dans le layout).
        View::composer(['layouts.auth', 'auth.*'], function ($view) {
            $role = AuthTheme::role();
            $view->with([
                'authRole'  => $role,
                'authMeta'  => AuthTheme::meta($role),
                'authLogin' => AuthTheme::loginUrl($role),
            ]);
        });

        // Accès via ngrok : forcer https et l'URL publique (liens, images du storage)
        if (! $this->app->runningInConsole()) {
            $host = request()->getHost();
            if (str_contains($host, 'ngrok')) {
                $root = 'https://'.$host;
                URL::forceRootUrl($root);
                URL::forceScheme('https');
                config(['app.url' => $root]);
                config(['filesystems.disks.public.url' => $root.'/storage']);
            }
        }

        // Désactiver la vérification SSL pour SMTP
        $this->app->afterResolving('mailer', function ($mailer) {
            $transport = $mailer->getSymfonyTransport();
            if ($transport instanceof \Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport) {
                $transport->setStreamOptions([
                    'ssl' => [
                        'verify_peer'       => false,
                        'verify_peer_name'  => false,
                        'allow_self_signed' => true,
                    ]
                ]);
            }
        });
    }
}