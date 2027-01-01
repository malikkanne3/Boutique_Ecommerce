<?php
namespace App\Services;

use App\Helpers\BrevoMail;
use App\Models\Notification;
use App\Models\Order;
use App\Models\User;
use App\Support\Portal;

/** Notifications internes + e-mails, sans jamais faire planter la requête. */
class Notifier
{
    public static function notify(?int $userId, string $title, string $body, string $icon = 'bell', string $color = 'primary', ?string $link = null, ?int $actorId = null, bool $push = true): void
    {
        if (! $userId) {
            return;
        }
        try {
            Notification::create([
                'user_id' => $userId,
                'title'   => $title,
                'body'    => $body,
                'icon'    => $icon,
                'color'   => $color,
                'link'    => $link,
                'actor_id' => $actorId,
            ]);
            if ($push) {
                \App\Support\WebPush::queueFor($userId);
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /**
     * Notification de MESSAGE (discussion privée ou groupe) :
     *  - une seule notification non lue par conversation (elle est mise à jour : « 3 messages »),
     *  - push sur le téléphone seulement si la personne n'est pas déjà active dans l'application,
     *    et au maximum une fois toutes les 45 secondes par conversation (aucun spam, aucun coût).
     */
    public static function chat(?int $toId, User $from, string $preview, string $link, ?string $group = null, int $count = 1): void
    {
        if (! $toId || (int) $toId === (int) $from->id) {
            return;
        }
        try {
            $title = '💬 ' . ($group ? "{$group} · {$from->name}" : $from->name) . ($count > 1 ? " ({$count} messages)" : '');
            $body  = \Illuminate\Support\Str::limit(trim($preview), 120);

            $existing = Notification::where('user_id', $toId)->where('link', $link)->where('is_read', false)->latest('id')->first();
            if ($existing) {
                $existing->update(['title' => $title, 'body' => $body, 'pushed_at' => null]);
            } else {
                self::notify($toId, $title, $body, $group ? 'people' : 'chat-dots', 'info', $link, $from->id, false);
            }

            $active = User::where('id', $toId)->where('last_active_at', '>=', now()->subSeconds(60))->exists();
            if (! $active && \Illuminate\Support\Facades\Cache::add("chat-push:{$toId}:{$link}", 1, 45)) {
                \App\Support\WebPush::queueFor($toId);
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /**
     * Envoie un e-mail habillé aux couleurs du site (en-tête avec logo, contenu, pied de page).
     * $html = contenu du message (balises h2, p, boutons et récapitulatifs de MailTemplate).
     * Ne fait jamais planter la requête.
     */
    public static function mail(?string $email, ?string $name, string $subject, string $html, array $opts = []): bool
    {
        if (! $email) {
            return false;
        }
        try {
            $body = \App\Support\MailTemplate::render($subject, $html, $opts);
            return BrevoMail::send($email, $name ?: $email, $subject, $body, $opts['embeds'] ?? [], $opts['attachments'] ?? []);
        } catch (\Throwable $e) {
            report($e);
            return false;
        }
    }

    /** Notifie le vendeur de la commande, ou tous les admins pour la boutique officielle. */
    public static function toSellerSide(Order $order, string $title, string $body, string $icon, string $color, string $routePrefix = 'order', ?int $actorId = null): void
    {
        if ($order->seller_id) {
            self::notify($order->seller_id, $title, $body, $icon, $color, Portal::path('vendeur', 'orders/' . $order->id), $actorId);
            return;
        }
        foreach (User::where('role', 'admin')->pluck('id') as $adminId) {
            self::notify($adminId, $title, $body, $icon, $color, Portal::path('admin', 'orders/' . $order->id), $actorId);
        }
    }

    public static function sellerEmail(Order $order): array
    {
        if ($order->seller) {
            return [$order->seller->email, $order->seller->display_name];
        }
        // Boutique officielle : ADMIN_EMAIL, sinon le 1er admin, sinon l'adresse d'expédition du site
        $email = config('shop.admin_email')
            ?: User::where('role', 'admin')->value('email')
            ?: config('mail.from.address');

        return [$email, 'Admin'];
    }
}
