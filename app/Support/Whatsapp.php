<?php
namespace App\Support;

use App\Models\User;

/**
 * Liens WhatsApp « click-to-chat » (wa.me) : gratuits, sans API, sans compte développeur.
 * Le message est pré-rempli, le client n'a plus qu'à appuyer sur « Envoyer ».
 */
class Whatsapp
{
    public const DEFAULT_COUNTRY_CODE = '221'; // Sénégal

    /**
     * Normalise un numéro en chiffres au format international (ex : « 77 123 45 67 » → 221771234567).
     * Retourne null si le numéro est vide ou invalide.
     */
    public static function normalize(?string $raw): ?string
    {
        $raw = trim((string) $raw);
        if ($raw === '') {
            return null;
        }

        $hasPlus = str_starts_with($raw, '+');
        $digits  = preg_replace('/\D+/', '', $raw);

        if (str_starts_with($digits, '00')) {          // 00221… → 221…
            $digits = substr($digits, 2);
        } elseif (! $hasPlus && strlen($digits) === 10 && str_starts_with($digits, '07')) {
            $digits = self::DEFAULT_COUNTRY_CODE . substr($digits, 1); // 077 123 45 67 → 221 77 123 45 67
        } elseif (! $hasPlus && strlen($digits) === 9 && $digits[0] === '7') {
            $digits = self::DEFAULT_COUNTRY_CODE . $digits; // numéro local sénégalais (7X XXX XX XX)
        }

        return (strlen($digits) >= 10 && strlen($digits) <= 15) ? $digits : null;
    }

    /** Lien https://wa.me/<numéro>?text=<message> (null si le numéro est invalide). */
    public static function link(?string $number, string $message): ?string
    {
        $n = self::normalize($number);
        return $n ? 'https://wa.me/' . $n . '?text=' . rawurlencode($message) : null;
    }

    /** Numéro d'affichage lisible : +221 77 123 45 67 */
    public static function pretty(?string $number): string
    {
        $n = self::normalize($number);
        if (! $n) {
            return (string) $number;
        }
        if (str_starts_with($n, '221') && strlen($n) === 12) {
            return '+221 ' . substr($n, 3, 2) . ' ' . substr($n, 5, 3) . ' ' . substr($n, 8, 2) . ' ' . substr($n, 10, 2);
        }
        return '+' . $n;
    }

    /** Numéro de la plateforme (boutique officielle / secours) : 1er admin avec un numéro, sinon WHATSAPP_NUMBER du .env. */
    public static function platformNumber(): ?string
    {
        $fromAdmin = User::where('role', 'admin')->whereNotNull('whatsapp_number')->where('whatsapp_number', '!=', '')->orderBy('id')->value('whatsapp_number');

        return self::normalize($fromAdmin ?: config('shop.whatsapp_number'));
    }
}
