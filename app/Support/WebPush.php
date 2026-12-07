<?php
namespace App\Support;

use App\Models\PushSubscription;
use Illuminate\Support\Facades\Http;

/**
 * Notifications push (Web Push) SANS bibliothèque externe, gratuites.
 *
 * Principe « signal sans contenu » : le serveur envoie un push vide, authentifié par une clé VAPID (JWT ES256).
 * Le service worker du téléphone demande alors à /push/pending le titre et le texte de la notification
 * (avec la session de l'utilisateur) et l'affiche. Aucun message personnel ne transite par Google/Apple/Mozilla.
 *
 * La paire de clés VAPID est créée automatiquement au premier usage : storage/app/vapid.json.
 * ⚠ Ne la supprimez pas : les téléphones déjà abonnés devraient se réabonner.
 */
class WebPush
{
    public static function available(): bool
    {
        return function_exists('openssl_pkey_new') && function_exists('openssl_sign');
    }

    private static function keyFile(): string
    {
        return storage_path('app/vapid.json');
    }

    public static function b64u(string $bin): string
    {
        return rtrim(strtr(base64_encode($bin), '+/', '-_'), '=');
    }

    private static ?string $lastError = null;

    public static function lastError(): ?string
    {
        return self::$lastError;
    }

    /** Fichiers openssl.cnf possibles (Windows/Laragon/XAMPP) : sans eux, openssl_pkey_new() échoue sur certaines installations. */
    private static function opensslConfigCandidates(): array
    {
        $c = [];
        if ($e = getenv('OPENSSL_CONF')) {
            $c[] = $e;
        }
        $bin = dirname(PHP_BINARY);
        array_push($c, $bin . '/extras/ssl/openssl.cnf', $bin . '/openssl.cnf', dirname($bin) . '/extras/ssl/openssl.cnf', '/etc/ssl/openssl.cnf');
        foreach (['C:/laragon/bin/php/*/extras/ssl/openssl.cnf', 'C:/laragon/bin/apache/*/conf/openssl.cnf', 'C:/xampp/php/extras/ssl/openssl.cnf', 'C:/xampp/apache/conf/openssl.cnf'] as $pattern) {
            foreach (glob($pattern) ?: [] as $g) {
                $c[] = $g;
            }
        }

        return array_values(array_unique(array_filter($c, 'is_file')));
    }

    /** @return array{private:string,public:string}|null */
    private static function generate(): ?array
    {
        $errors = [];
        foreach (array_merge([null], self::opensslConfigCandidates()) as $cfg) {
            while (openssl_error_string() !== false) { /* vide la file d'erreurs */ }
            $opts = ['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1'] + ($cfg ? ['config' => $cfg] : []);
            $res  = @openssl_pkey_new($opts);
            if (! $res) {
                $errors[] = ($cfg ?: 'config par défaut') . ' : ' . (openssl_error_string() ?: 'échec');
                continue;
            }
            $pem = '';
            $ok  = $cfg ? @openssl_pkey_export($res, $pem, null, ['config' => $cfg]) : @openssl_pkey_export($res, $pem);
            if (! $ok) {
                $errors[] = ($cfg ?: 'config par défaut') . ' (export) : ' . (openssl_error_string() ?: 'échec');
                continue;
            }
            $d = openssl_pkey_get_details($res);
            $x = str_pad($d['ec']['x'], 32, "\0", STR_PAD_LEFT);
            $y = str_pad($d['ec']['y'], 32, "\0", STR_PAD_LEFT);

            return ['private' => $pem, 'public' => self::b64u("\x04" . $x . $y)];
        }
        self::$lastError = implode(' | ', $errors);

        return null;
    }

    /** @return array{private:string,public:string} clé privée (PEM) et clé publique (base64url, point non compressé) */
    public static function keys(): array
    {
        $file = self::keyFile();
        if (is_file($file)) {
            $k = json_decode((string) file_get_contents($file), true);
            if (is_array($k) && ! empty($k['private']) && ! empty($k['public'])) {
                return $k;
            }
        }

        $keys = self::generate();
        if (! $keys) {
            throw new \RuntimeException('Impossible de créer la clé VAPID : ' . self::$lastError);
        }
        $dir = dirname($file);
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        if (@file_put_contents($file, json_encode($keys)) === false) {
            throw new \RuntimeException('Impossible d\'écrire ' . $file . ' (droits d\'écriture ?).');
        }

        return $keys;
    }

    public static function publicKey(): ?string
    {
        try {
            return self::available() ? self::keys()['public'] : null;
        } catch (\Throwable $e) {
            self::$lastError = $e->getMessage();
            report($e);
            return null;
        }
    }

    /** Convertit une signature ECDSA DER en 64 octets (r || s) attendus par JWT ES256. */
    public static function derToRaw(string $der): string
    {
        $pos = 2;                                   // SEQUENCE
        if (ord($der[1]) & 0x80) {
            $pos += ord($der[1]) & 0x7f;
        }
        $parts = [];
        for ($i = 0; $i < 2; $i++) {
            $pos++;                                 // 0x02 (INTEGER)
            $len = ord($der[$pos++]);
            $int = substr($der, $pos, $len);
            $pos += $len;
            $int = ltrim($int, "\0");
            $parts[] = str_pad($int, 32, "\0", STR_PAD_LEFT);
        }
        return $parts[0] . $parts[1];
    }

    public static function jwt(string $audience, ?string $subject = null): string
    {
        $subject = $subject ?: 'mailto:' . (config('mail.from.address') ?: 'contact@example.com');
        $header  = self::b64u(json_encode(['typ' => 'JWT', 'alg' => 'ES256']));
        $claims  = self::b64u(json_encode(['aud' => $audience, 'exp' => time() + 12 * 3600, 'sub' => $subject]));
        $input   = $header . '.' . $claims;

        if (! openssl_sign($input, $der, self::keys()['private'], OPENSSL_ALGO_SHA256)) {
            throw new \RuntimeException('Signature VAPID impossible.');
        }
        return $input . '.' . self::b64u(self::derToRaw($der));
    }

    /** Bundle de certificats pour cURL sous Windows (évite « cURL error 60 ») quand php.ini n'en définit pas. */
    private static function caBundle()
    {
        if (ini_get('curl.cainfo') || ini_get('openssl.cafile')) {
            return true; // déjà configuré
        }
        $bin = dirname(PHP_BINARY);
        foreach ([$bin . '/extras/ssl/cacert.pem', $bin . '/cacert.pem', 'C:/laragon/etc/ssl/cacert.pem', 'C:/xampp/apache/bin/curl-ca-bundle.crt'] as $f) {
            if (is_file($f)) {
                return $f;
            }
        }
        foreach (glob('C:/laragon/bin/php/*/extras/ssl/cacert.pem') ?: [] as $f) {
            return $f;
        }

        return true;
    }

    /** Envoie un push vide et retourne le détail : code HTTP, réponse, erreur réseau. */
    public static function sendDetailed(PushSubscription $sub): array
    {
        $host = (string) parse_url($sub->endpoint, PHP_URL_HOST);
        try {
            $p = parse_url($sub->endpoint);
            if (empty($p['scheme']) || empty($p['host'])) {
                return ['host' => $host, 'code' => 0, 'body' => '', 'error' => 'Adresse d\'abonnement invalide.'];
            }
            $aud = $p['scheme'] . '://' . $p['host'] . (isset($p['port']) ? ':' . $p['port'] : '');

            $response = Http::timeout(8)->withOptions(['verify' => self::caBundle()])->withHeaders([
                'Authorization' => 'vapid t=' . self::jwt($aud) . ', k=' . self::keys()['public'],
                'TTL'           => '86400',
                'Urgency'       => 'high',
            ])->withBody('', 'application/octet-stream')->post($sub->endpoint);

            $code = $response->status();
            if (in_array($code, [404, 410], true)) {
                $sub->delete(); // abonnement expiré ou désinstallé
            }
            if ($code < 200 || $code >= 300) {
                \Illuminate\Support\Facades\Log::warning("Push refusé par {$host} : HTTP {$code} " . mb_substr((string) $response->body(), 0, 300));
            }

            return ['host' => $host, 'code' => $code, 'body' => mb_substr((string) $response->body(), 0, 300), 'error' => null];
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning("Push impossible vers {$host} : " . $e->getMessage());

            return ['host' => $host, 'code' => 0, 'body' => '', 'error' => $e->getMessage()];
        }
    }

    /** Envoie un push vide à un abonnement. Retourne le code HTTP (0 si erreur réseau). */
    public static function send(PushSubscription $sub): int
    {
        return self::sendDetailed($sub)['code'];
    }

    public static function notifyUser(int $userId): void
    {
        foreach (PushSubscription::where('user_id', $userId)->latest()->take(5)->get() as $sub) {
            self::send($sub);
        }
    }

    /** À appeler quand une notification vient d'être créée : le push part APRÈS l'envoi de la page (aucun ralentissement). */
    public static function queueFor(int $userId): void
    {
        if (! self::available()) {
            return;
        }
        try {
            if (! PushSubscription::where('user_id', $userId)->exists()) {
                return;
            }
            app()->terminating(fn () => self::notifyUser($userId));
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
