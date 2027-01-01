<?php
namespace App\Support;

use App\Models\User;
use Illuminate\Auth\Events\{Failed, Login, PasswordReset, Validated};
use Illuminate\Support\Facades\{Event, Password, Schema};
use Illuminate\Validation\ValidationException;

/** Admin et vendeur : blocage après 3 (admin) ou 5 (vendeur) échecs. Client et livreur : suggestion après 5. */
class LoginGuard
{
    private const MAX = ['admin' => 3, 'vendeur' => 5];

    public static function register(): void
    {
        Event::listen(Failed::class, function ($e) {
            $u = $e->user;
            if (! $u || ! self::ready()) return;
            $u->forceFill(['failed_logins' => $u->failed_logins + 1])->saveQuietly();
            if (in_array($u->role, ['admin', 'vendeur'], true)) {
                if ($u->must_reset || $u->failed_logins >= self::MAX[$u->role]) self::lock($u);
                $left = self::MAX[$u->role] - $u->failed_logins;
                self::stop("Identifiants incorrects. Il vous reste $left tentative(s) avant le blocage du compte.");
            }
            if ($u->failed_logins >= 5) {
                // pas d’exception : la limitation anti-robot de Laravel continue de compter
                request()->attributes->set('login_hint', 'Identifiants incorrects. Vous avez du mal à vous connecter ? Utilisez « Mot de passe oublié ».');
            }
        });
        // Le bon mot de passe ne suffit pas tant que le compte est bloqué
        Event::listen(Validated::class, fn ($e) => self::ready() && $e->user->must_reset ? self::lock($e->user) : null);
        Event::listen(Login::class, function ($e) {
            if (self::ready() && ! $e->user->must_reset && $e->user->failed_logins) {
                $e->user->forceFill(['failed_logins' => 0])->saveQuietly();
            }
        });
        Event::listen(PasswordReset::class, function ($e) {
            if (self::ready()) $e->user->forceFill(['failed_logins' => 0, 'must_reset' => false])->saveQuietly();
        });
    }

    private static function ready(): bool
    {
        static $ok = null;
        return $ok ??= Schema::hasColumn('users', 'must_reset');
    }

    private static function lock(User $u): void
    {
        $u->forceFill(['must_reset' => true])->saveQuietly();
        rescue(fn () => Password::sendResetLink(['email' => $u->email])); // Laravel limite les renvois rapprochés
        self::stop('Compte bloqué après plusieurs échecs. Un lien de réinitialisation a été envoyé à votre adresse e-mail.');
    }

    private static function stop(string $message): void
    {
        throw ValidationException::withMessages(['email' => $message]);
    }
}
