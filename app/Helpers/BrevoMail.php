<?php
namespace App\Helpers;

use App\Support\MailTemplate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Point d'envoi UNIQUE des e-mails de l'application.
 * (Le nom de la classe est conservé pour ne pas casser les appels existants.)
 *
 * Utilise le système de mail de Laravel avec la configuration MAIL_* du .env (SMTP Brevo).
 * Le logo est joint au message (image intégrée) et une version texte est ajoutée : meilleur affichage, moins de spam.
 */
class BrevoMail
{
    /** Envoi « silencieux » : ne lève jamais d'exception, retourne true/false et note l'erreur dans les logs. */
    /**
     * @param array $embeds      [%%PLACEHOLDER%% => ['file' => chemin, 'name' => nom, 'mime' => type, 'fallback' => url]] : images intégrées (cid)
     * @param array $attachments [['name' => …, 'data' => contenu, 'mime' => type]] : pièces jointes
     */
    public static function send(string $toEmail, string $toName, string $subject, string $htmlContent, array $embeds = [], array $attachments = []): bool
    {
        $toEmail = trim($toEmail);

        if (! filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            Log::warning('Mail ignoré : adresse invalide.', ['to' => $toEmail, 'subject' => $subject]);
            return false;
        }

        try {
            self::deliver($toEmail, $toName, $subject, $htmlContent, $embeds, $attachments);
            Log::info('Mail envoyé.', ['to' => $toEmail, 'subject' => $subject, 'mailer' => config('mail.default')]);
            return true;
        } catch (\Throwable $e) {
            Log::error('Mail NON envoyé : ' . $e->getMessage(), [
                'to'      => $toEmail,
                'subject' => $subject,
                'mailer'  => config('mail.default'),
                'host'    => config('mail.mailers.smtp.host'),
            ]);
            return false;
        }
    }

    /** Envoi qui LÈVE l'exception en cas d'échec (utilisé par « php artisan mail:test » pour afficher la vraie erreur). */
    public static function deliver(string $toEmail, ?string $toName, string $subject, string $htmlContent, array $embeds = [], array $attachments = []): void
    {
        $htmlContent = \App\Support\MailTheme::apply($htmlContent, $toEmail);

        Mail::html($htmlContent, function ($message) use ($toEmail, $toName, $subject, $htmlContent, $embeds, $attachments) {
            $message->to($toEmail, $toName ?: null)->subject($subject);

            $html = $htmlContent;
            if (str_contains($html, MailTemplate::LOGO_PLACEHOLDER)) {
                $logo = public_path('images/mail-logo-white.png');
                try {
                    $src = is_file($logo)
                        ? $message->embedData(file_get_contents($logo), 'logo-eshop-sn.png', 'image/png')
                        : asset('images/mail-logo-white.png');
                } catch (\Throwable $e) {
                    $src = asset('images/mail-logo-white.png');
                }
                $html = str_replace(MailTemplate::LOGO_PLACEHOLDER, $src, $html);
            }
            // Images supplémentaires (logos de la facture) : intégrées au message, avec l'URL publique en secours
            foreach ($embeds as $placeholder => $img) {
                if (! str_contains($html, $placeholder)) {
                    continue;
                }
                try {
                    $src = (! empty($img['file']) && is_file($img['file']))
                        ? $message->embedData(file_get_contents($img['file']), $img['name'] ?? basename($img['file']), $img['mime'] ?? 'image/png')
                        : ($img['fallback'] ?? '');
                } catch (\Throwable $e) {
                    $src = $img['fallback'] ?? '';
                }
                $html = str_replace($placeholder, $src, $html);
            }
            foreach ($attachments as $att) {
                $message->attachData($att['data'], $att['name'], ['mime' => $att['mime'] ?? 'application/octet-stream']);
            }
            $message->html($html);
            $message->text(self::plain($html));
        });
    }

    /** Version texte brut d'un message HTML (liens conservés). */
    public static function plain(string $html): string
    {
        $t = preg_replace('#<(style|head|script)\b.*?</\1>#is', '', $html);
        $t = preg_replace('#<a\b[^>]*href="([^"]+)"[^>]*>(.*?)</a>#is', '$2 ($1)', $t);
        $t = preg_replace('#</t[dh]>#i', '  ', $t);
        $t = preg_replace('#<\s*br\s*/?>|</(p|h[1-6]|tr|div|li|table)>#i', "\n", $t);
        $t = html_entity_decode(strip_tags($t), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $t = preg_replace("/[ \t\x{00A0}\x{2007}\x{200C}]+/u", ' ', $t);
        $t = preg_replace("/\n[ ]+/", "\n", $t);

        return trim(preg_replace("/\n{3,}/", "\n\n", $t));
    }
}
