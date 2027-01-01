<?php
namespace App\Support;

/** Aides PWA : transforme une URL absolue en chemin relatif (avec query) valable derrière ngrok, http/https ou sous-dossier. */
class Pwa
{
    public static function rel(string $absoluteUrl): string
    {
        $p = parse_url($absoluteUrl);
        $path = ($p['path'] ?? '') !== '' ? $p['path'] : '/';

        return $path . (isset($p['query']) ? '?' . $p['query'] : '');
    }

    /** Fichier public (ex. images/pwa/vendeur-192.png) en chemin relatif. */
    public static function asset(string $file): string
    {
        return self::rel(asset($file));
    }

    /** Racine de l'application ("/" ou "/ecommerce/public/"). */
    public static function base(): string
    {
        return rtrim(self::rel(url('/')), '/') . '/';
    }
}
