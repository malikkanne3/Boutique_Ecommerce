<?php
namespace App\Support;

use App\Models\User;
use App\Services\Notifier;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

/**
 * Double authentification par e-mail pour les comptes administrateur ET vendeur :
 * après le mot de passe, un code à 6 chiffres (valable 10 minutes, 5 essais) est envoyé à l'adresse du compte.
 * Désactivable en urgence avec ADMIN_2FA=false / VENDEUR_2FA=false dans le .env (par exemple si l'envoi des e-mails est en panne).
 */
class TwoFactor
{
    public const TTL_MINUTES = 10;
    public const MAX_ATTEMPTS = 5;

    public static function enabled(): bool
    {
        return (bool) config('shop.admin_2fa', true);
    }

    /** La double authentification s'applique-t-elle à ce compte ? (administrateur et vendeur) */
    public static function required(User $user): bool
    {
        return match ($user->role) {
            'admin'   => (bool) config('shop.admin_2fa', true),
            'vendeur' => (bool) config('shop.vendeur_2fa', true),
            default   => false,
        };
    }

    private static function key(int $userId): string
    {
        return '2fa:code:' . $userId;
    }

    /** Génère et envoie un nouveau code. Retourne false si l'e-mail n'a pas pu partir. */
    public static function send(User $user): bool
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        Cache::put(self::key($user->id), ['hash' => Hash::make($code), 'attempts' => 0], now()->addMinutes(self::TTL_MINUTES));

        $when = now()->format('d/m/Y à H:i');
        $ip   = request()->ip();

        return Notifier::mail(
            $user->email,
            $user->name,
            '🔐 Votre code de connexion : ' . $code,
            '<h2>Code de vérification</h2>'
            . '<p>Bonjour <strong>' . e($user->name) . '</strong>, une connexion à votre espace <strong>' . ($user->isAdmin() ? 'administrateur' : 'vendeur') . '</strong> vient d\'être demandée avec votre mot de passe. Saisissez ce code pour la valider :</p>'
            . MailTemplate::code($code, 'Valable ' . self::TTL_MINUTES . ' minutes · à usage unique')
            . MailTemplate::note('Demande du ' . $when . ' · adresse IP ' . e((string) $ip) . '<br><b>Ce n\'est pas vous ?</b> Ne communiquez jamais ce code et changez votre mot de passe immédiatement.', 'warn')
        );
    }

    /** @return string 'ok' | 'bad' | 'expired' | 'locked' */
    public static function check(User $user, string $input): string
    {
        $entry = Cache::get(self::key($user->id));
        if (! $entry) {
            return 'expired';
        }
        if (($entry['attempts'] ?? 0) >= self::MAX_ATTEMPTS) {
            Cache::forget(self::key($user->id));
            return 'locked';
        }
        if (Hash::check(preg_replace('/\D/', '', $input), $entry['hash'])) {
            Cache::forget(self::key($user->id));
            return 'ok';
        }
        $entry['attempts'] = ($entry['attempts'] ?? 0) + 1;
        Cache::put(self::key($user->id), $entry, now()->addMinutes(self::TTL_MINUTES));

        if ($entry['attempts'] >= self::MAX_ATTEMPTS) {
            Cache::forget(self::key($user->id));
            return 'locked';
        }

        return 'bad';
    }

    public static function forget(int $userId): void
    {
        Cache::forget(self::key($userId));
    }

    /** a***@gmail.com */
    public static function mask(string $email): string
    {
        [$name, $domain] = array_pad(explode('@', $email, 2), 2, '');
        return mb_substr($name, 0, 1) . str_repeat('•', max(2, mb_strlen($name) - 1)) . '@' . $domain;
    }
}
