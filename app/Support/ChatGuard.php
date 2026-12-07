<?php
namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/** Empêche l'envoi en double d'un même message (double clic, touche Entrée répétée, rechargement de la requête). */
class ChatGuard
{
    /** Vrai si ce formulaire (jeton `send_token`) a déjà été traité. À appeler AVANT ChatPayload::build() (qui enregistre les fichiers). */
    public static function alreadySent(Request $request): bool
    {
        $token = (string) $request->input('send_token', '');
        if ($token === '' || strlen($token) > 64) {
            return false;
        }
        try {
            return ! Cache::add('chat-send:' . auth()->id() . ':' . $token, 1, 300);
        } catch (\Throwable $e) {
            return false;
        }
    }

    /** Vrai si ce même message vient d'être transféré vers la même destination (double clic sur « Transférer »). */
    public static function repeatedForward(string $scope, int $sourceId): bool
    {
        try {
            return ! Cache::add('chat-fwd:' . sha1($scope . '|' . auth()->id() . '|' . $sourceId), 1, 5);
        } catch (\Throwable $e) {
            return false;
        }
    }

    /** Vrai si le même texte vient d'être envoyé par le même utilisateur au même destinataire dans les 3 dernières secondes. */
    public static function repeatedText(string $scope, array $payload): bool
    {
        if (($payload['type'] ?? 'text') !== 'text' || ! empty($payload['forwarded_from'])) {
            return false;
        }
        try {
            return ! Cache::add('chat-dup:' . sha1($scope . '|' . auth()->id() . '|' . $payload['body']), 1, 3);
        } catch (\Throwable $e) {
            return false;
        }
    }
}
