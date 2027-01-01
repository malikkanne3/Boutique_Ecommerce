<?php
namespace App\Support;

use App\Models\Order;

/**
 * Gabarit des e-mails E-Shop SN : en-tête violet avec le logo, contenu lisible, pied de page.
 * Mise en page en tableaux + styles « inline » : compatible Gmail, Outlook, Yahoo et les applications mobiles.
 * Le logo est joint au message (image intégrée « cid ») : il s'affiche même si l'adresse du site est privée ou change.
 */
class MailTemplate
{
    public const LOGO_PLACEHOLDER = '%%LOGO%%';

    private const FONT = "-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif";

    private static function esc(?string $s): string
    {
        return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
    }

    /** Applique le style aux balises simples (h2, p, ul…) écrites dans le contenu des messages. */
    public static function inline(string $html): string
    {
        $f = self::FONT;

        // Anciens boutons « <p style="text-align:center…"><a style="background:#xxx…">Libellé</a></p> » → boutons compatibles Outlook
        $html = preg_replace_callback(
            '#<p style="text-align:center;margin:[^"]*"><a href="([^"]+)" style="background:(\#[0-9a-fA-F]{3,6});[^"]*">(.*?)</a></p>#s',
            fn ($m) => self::button(html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'), trim(strip_tags($m[3])), $m[2]),
            $html
        ) ?? $html;

        return strtr($html, [
            '<h2>' => "<h2 style=\"margin:0 0 14px;font-family:{$f};font-size:22px;line-height:1.3;font-weight:800;color:#1d1437\">",
            '<h3>' => "<h3 style=\"margin:20px 0 8px;font-family:{$f};font-size:16px;line-height:1.3;font-weight:800;color:#1d1437\">",
            '<p>'  => "<p style=\"margin:0 0 14px;font-family:{$f};font-size:15px;line-height:1.65;color:#4a4468\">",
            '<ul>' => "<ul style=\"margin:0 0 14px;padding-left:20px;font-family:{$f};font-size:15px;line-height:1.65;color:#4a4468\">",
            '<li>' => '<li style="margin-bottom:4px">',
        ]);
    }

    /** Bouton « bulletproof » (s'affiche correctement même sur Outlook). */
    public static function button(string $url, string $label, string $bg = '#7c3aed'): string
    {
        $f = self::FONT;
        return '<table role="presentation" cellpadding="0" cellspacing="0" border="0" align="center" style="margin:24px auto"><tr>'
            . '<td align="center" bgcolor="' . $bg . '" style="border-radius:12px;background:' . $bg . '">'
            . '<a href="' . self::esc($url) . '" target="_blank" style="display:inline-block;padding:14px 30px;font-family:' . $f . ';font-size:15px;font-weight:700;color:#ffffff;text-decoration:none;border-radius:12px">' . self::esc($label) . '</a>'
            . '</td></tr></table>';
    }

    public static function whatsappButton(string $url, string $label = 'Payer via WhatsApp'): string
    {
        return self::button($url, '💬  ' . $label, '#25d366');
    }

    /** Encadré mis en avant (info, astuce, avertissement). */
    public static function note(string $html, string $tone = 'info'): string
    {
        [$bg, $bd, $fg] = ['warn' => ['#fffbeb', '#fde68a', '#92400e'], 'ok' => ['#ecfdf5', '#a7f3d0', '#065f46'], 'info' => ['#f5f1ff', '#e2d6fb', '#4c1d95']][$tone] ?? ['#f5f1ff', '#e2d6fb', '#4c1d95'];
        return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 16px"><tr><td style="background:' . $bg . ';border:1px solid ' . $bd . ';border-radius:12px;padding:14px 16px;font-family:' . self::FONT . ';font-size:14px;line-height:1.55;color:' . $fg . '">' . $html . '</td></tr></table>';
    }

    /** Code à gros caractères (code de livraison, mot de passe provisoire…). */
    public static function code(string $code, string $caption = ''): string
    {
        return '<table role="presentation" align="center" cellpadding="0" cellspacing="0" style="margin:18px auto"><tr><td align="center" style="background:#f5f1ff;border:2px dashed #7c3aed;border-radius:14px;padding:16px 34px;font-family:\'Courier New\',monospace;font-size:34px;font-weight:800;letter-spacing:8px;color:#5b21b6">'
            . self::esc($code) . '</td></tr>'
            . ($caption !== '' ? '<tr><td align="center" style="padding-top:8px;font-family:' . self::FONT . ';font-size:12px;color:#8a84a3">' . self::esc($caption) . '</td></tr>' : '')
            . '</table>';
    }

    /** Récapitulatif d'une commande : articles, livraison, total, paiement, adresse. */
    public static function orderSummary(Order $order): string
    {
        $order->loadMissing('products');
        $f = self::FONT;
        $rows = '';
        foreach ($order->products as $p) {
            $opt = trim(($p->pivot->size ?? '') . ' ' . ($p->pivot->color ?? ''));
            $line = (float) $p->pivot->price * (int) $p->pivot->quantity;
            $rows .= '<tr>'
                . '<td style="padding:10px 0;border-bottom:1px solid #f0eaff;font-family:' . $f . ';font-size:14px;color:#1d1437">' . self::esc($p->name)
                . ($opt !== '' ? '<br><span style="font-size:12px;color:#8a84a3">' . self::esc($opt) . '</span>' : '') . '</td>'
                . '<td align="center" style="padding:10px 8px;border-bottom:1px solid #f0eaff;font-family:' . $f . ';font-size:14px;color:#4a4468;white-space:nowrap">× ' . (int) $p->pivot->quantity . '</td>'
                . '<td align="right" style="padding:10px 0;border-bottom:1px solid #f0eaff;font-family:' . $f . ';font-size:14px;font-weight:700;color:#1d1437;white-space:nowrap">' . self::money($line) . '</td></tr>';
        }

        $totals = '<tr><td colspan="2" style="padding:10px 0 4px;font-family:' . $f . ';font-size:13px;color:#6c6590">Articles</td><td align="right" style="padding:10px 0 4px;font-family:' . $f . ';font-size:13px;color:#6c6590;white-space:nowrap">' . self::money($order->items_total) . '</td></tr>';
        if ($order->discount_amount > 0) {
            $totals .= '<tr><td colspan="2" style="padding:4px 0;font-family:' . $f . ';font-size:13px;color:#047857">Réduction' . ($order->coupon_code ? ' (' . self::esc($order->coupon_code) . ')' : '') . '</td><td align="right" style="padding:4px 0;font-family:' . $f . ';font-size:13px;color:#047857;white-space:nowrap">- ' . self::money($order->discount_amount) . '</td></tr>';
        }
        if ($order->delivery_zone || $order->delivery_fee > 0) {
            $totals .= '<tr><td colspan="2" style="padding:4px 0;font-family:' . $f . ';font-size:13px;color:#6c6590">Livraison' . ($order->delivery_zone ? ' — ' . self::esc($order->delivery_zone) : '') . '</td><td align="right" style="padding:4px 0;font-family:' . $f . ';font-size:13px;color:#6c6590;white-space:nowrap">' . self::esc($order->formatted_delivery_fee) . '</td></tr>';
        }
        $totals .= '<tr><td colspan="2" style="padding:10px 0 0;font-family:' . $f . ';font-size:16px;font-weight:800;color:#1d1437">Total</td><td align="right" style="padding:10px 0 0;font-family:' . $f . ';font-size:18px;font-weight:800;color:#7c3aed;white-space:nowrap">' . self::esc($order->formatted_total) . '</td></tr>';

        $meta = '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-top:18px"><tr>'
            . '<td valign="top" width="50%" style="padding-right:8px;font-family:' . $f . ';font-size:13px;line-height:1.55;color:#4a4468"><b style="color:#1d1437">Paiement</b><br>' . self::esc($order->payment_label) . '</td>'
            . '<td valign="top" width="50%" style="padding-left:8px;font-family:' . $f . ';font-size:13px;line-height:1.55;color:#4a4468"><b style="color:#1d1437">Livraison à</b><br>' . self::esc($order->customer_name) . '<br>' . nl2br(self::esc($order->shipping_address)) . '</td>'
            . '</tr></table>';

        return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="width:100%;margin:6px 0 16px"><tr><td style="background:#ffffff;border:1px solid #ece4ff;border-radius:14px;padding:16px 18px">'
            . '<div style="font-family:' . $f . ';font-size:12px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:#7c3aed;margin-bottom:6px">Commande ' . self::esc($order->order_number) . '</div>'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="width:100%">' . $rows . $totals . '</table>'
            . $meta
            . '</td></tr></table>';
    }

    public const INV_LOGO_ESHOP = '%%INV_LOGO_ESHOP%%';
    public const INV_LOGO_SHOP  = '%%INV_LOGO_SHOP%%';

    /** Images à intégrer au message (cid) pour la facture : logo E-Shop SN et logo de la boutique concernée. */
    public static function invoiceEmbeds(Order $order): array
    {
        $embeds = [self::INV_LOGO_ESHOP => ['file' => public_path('images/logo-mail.png'), 'name' => 'logo-eshop-sn.png', 'mime' => 'image/png', 'fallback' => asset('images/logo-mail.png')]];
        if ($file = $order->shop_logo_file) {
            $embeds[self::INV_LOGO_SHOP] = ['file' => $file, 'name' => 'logo-boutique.' . pathinfo($file, PATHINFO_EXTENSION), 'mime' => mime_content_type($file) ?: 'image/png', 'fallback' => $order->shop_logo_url];
        }

        return $embeds;
    }

    /** Facture en pièce jointe : un vrai fichier PDF (le client l'ouvre, puis l'imprime ou l'enregistre). */
    public static function invoiceAttachment(Order $order): array
    {
        $order->loadMissing(['products', 'seller', 'user']);

        return ['name' => \App\Support\InvoicePdf::filename($order), 'mime' => 'application/pdf', 'data' => \App\Support\InvoicePdf::render($order)];
    }

    /** Facture complète, lisible dans l'e-mail : logos (E-Shop SN + boutique), parties, articles, livraison, total, paiement. */
    public static function invoice(Order $order): string
    {
        $order->loadMissing(['products', 'seller']);
        $f = self::FONT;
        $td = 'font-family:' . $f . ';font-size:13px;color:#4a4468;';
        $hasShop = (bool) $order->shop_logo_file;

        $logos = '<img src="' . self::INV_LOGO_ESHOP . '" width="130" alt="E-Shop SN" style="display:block;border:0;height:auto;width:130px">';
        $shop = $hasShop
            ? '<table role="presentation" cellpadding="0" cellspacing="0"><tr><td style="padding-right:10px"><img src="' . self::INV_LOGO_SHOP . '" width="44" height="44" alt="' . self::esc($order->seller_name) . '" style="display:block;border:0;border-radius:10px;width:44px;height:44px"></td>'
              . '<td style="font-family:' . $f . ';font-size:14px;font-weight:800;color:#1d1437">' . self::esc($order->seller_name) . '</td></tr></table>'
            : '<div style="font-family:' . $f . ';font-size:14px;font-weight:800;color:#1d1437">' . self::esc($order->seller_name) . '</div>';

        $rows = '';
        foreach ($order->products as $p) {
            $opt = trim(($p->pivot->size ? 'Taille ' . $p->pivot->size : '') . ' ' . ($p->pivot->color ?? ''));
            $rows .= '<tr><td style="padding:9px 6px;border-bottom:1px solid #f0eaff;' . $td . 'color:#1d1437">' . self::esc($p->name)
                . ($opt !== '' ? '<br><span style="font-size:11px;color:#8a84a3">' . self::esc($opt) . '</span>' : '') . '</td>'
                . '<td align="center" style="padding:9px 6px;border-bottom:1px solid #f0eaff;' . $td . '">' . (int) $p->pivot->quantity . '</td>'
                . '<td align="right" style="padding:9px 6px;border-bottom:1px solid #f0eaff;' . $td . 'white-space:nowrap">' . self::money($p->pivot->price) . '</td>'
                . '<td align="right" style="padding:9px 6px;border-bottom:1px solid #f0eaff;' . $td . 'font-weight:700;color:#1d1437;white-space:nowrap">' . self::money($p->pivot->price * $p->pivot->quantity) . '</td></tr>';
        }

        $tot = fn ($l, $v, $strong = false) => '<tr><td style="padding:4px 6px;' . $td . ($strong ? 'font-size:15px;font-weight:800;color:#1d1437;border-top:2px solid #1d1437;padding-top:9px' : '') . '">' . $l . '</td>'
            . '<td align="right" style="padding:4px 6px;' . $td . ($strong ? 'font-size:16px;font-weight:800;color:#7c3aed;border-top:2px solid #1d1437;padding-top:9px' : 'font-weight:700;color:#1d1437') . ';white-space:nowrap">' . $v . '</td></tr>';
        $totals = $tot('Sous-total articles', self::money($order->items_total));
        if ($order->discount_amount > 0) {
            $totals .= $tot('Réduction' . ($order->coupon_code ? ' (' . self::esc($order->coupon_code) . ')' : ''), '- ' . self::money($order->discount_amount));
        }
        if ($order->delivery_zone || $order->delivery_fee > 0) {
            $totals .= $tot('Livraison' . ($order->delivery_zone ? ' (' . self::esc($order->delivery_zone) . ')' : ''), self::money($order->delivery_fee));
        }
        $totals .= $tot('Total TTC', self::money($order->total_amount), true);

        $paid = $order->payment_status === 'paid';
        $badge = '<span style="display:inline-block;padding:3px 11px;border-radius:99px;font-size:11px;font-weight:800;background:' . ($paid ? '#d1fae5;color:#047857' : '#fef3c7;color:#b45309') . '">' . ($paid ? 'PAYÉE' : 'À RÉGLER') . '</span>';

        $party = fn ($title, $html) => '<td valign="top" width="33%" style="padding-right:10px;' . $td . 'line-height:1.55"><div style="font-size:10px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:#7c3aed;padding-bottom:3px">' . $title . '</div>' . $html . '</td>';

        return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="width:100%;margin:8px 0 18px;border:1px solid #e6ddfb;border-radius:14px;border-collapse:separate"><tr><td style="padding:20px 20px 8px">'
            // en-tête : logo E-Shop SN, logo boutique, n° de facture
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-bottom:3px solid #7c3aed"><tr>'
            . '<td valign="middle" style="padding-bottom:14px">' . $logos . '</td>'
            . '<td valign="middle" style="padding-bottom:14px;padding-left:12px">' . $shop . '</td>'
            . '<td valign="middle" align="right" style="padding-bottom:14px;font-family:' . $f . '"><div style="font-size:20px;font-weight:800;color:#1d1437">FACTURE</div>'
            . '<div style="font-size:11px;color:#8a84a3">N° FAC-' . self::esc($order->order_number) . '<br>' . $order->created_at->format('d/m/Y') . '</div></td></tr></table>'
            // parties
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:16px 0"><tr>'
            . $party('Vendeur', '<b style="color:#1d1437">' . self::esc($order->seller_name) . '</b>' . ($order->seller ? '<br>' . self::esc((string) $order->seller->address) . '<br>' . self::esc((string) $order->seller->phone) : '<br>Dakar, Sénégal'))
            . $party('Facturé à', '<b style="color:#1d1437">' . self::esc($order->customer_name) . '</b><br>' . self::esc((string) $order->customer_phone) . '<br>' . self::esc((string) $order->shipping_address))
            . $party('Commande', '<b style="color:#1d1437">' . self::esc($order->order_number) . '</b><br>' . self::esc($order->payment_label) . '<br>' . $badge)
            . '</tr></table>'
            // articles
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="width:100%;border-collapse:collapse"><tr>'
            . '<th align="left" style="padding:8px 6px;border-bottom:2px solid #e6ddfb;font-family:' . $f . ';font-size:10px;letter-spacing:.08em;text-transform:uppercase;color:#8a84a3">Désignation</th>'
            . '<th align="center" style="padding:8px 6px;border-bottom:2px solid #e6ddfb;font-family:' . $f . ';font-size:10px;letter-spacing:.08em;text-transform:uppercase;color:#8a84a3">Qté</th>'
            . '<th align="right" style="padding:8px 6px;border-bottom:2px solid #e6ddfb;font-family:' . $f . ';font-size:10px;letter-spacing:.08em;text-transform:uppercase;color:#8a84a3">Prix</th>'
            . '<th align="right" style="padding:8px 6px;border-bottom:2px solid #e6ddfb;font-family:' . $f . ';font-size:10px;letter-spacing:.08em;text-transform:uppercase;color:#8a84a3">Total</th></tr>' . $rows . '</table>'
            . '<table role="presentation" align="right" cellpadding="0" cellspacing="0" style="margin:12px 0 6px;min-width:240px"><tbody>' . $totals . '</tbody></table>'
            . '<div style="clear:both"></div>'
            . '<div style="padding:12px 0 8px;font-family:' . $f . ';font-size:11px;color:#8a84a3;text-align:center">Facture générée par E-Shop SN · Merci pour votre confiance.</div>'
            . '</td></tr></table>';
    }

    private static function money($n): string
    {
        return number_format((float) $n, 0, ',', "\u{202F}") . ' FCFA';
    }

    /** Page e-mail complète. $content = HTML du message (h2, p, boutons, récapitulatifs…). */
    public static function render(string $subject, string $content, array $o = []): string
    {
        $f        = self::FONT;
        $site     = $o['site_url'] ?? rtrim((string) url('/'), '/') . '/';
        $siteName = 'E-Shop SN';
        $pre      = $o['preheader'] ?? mb_substr(trim(preg_replace('/\s+/', ' ', strip_tags($content))), 0, 110);
        $body     = self::inline($content);
        $year     = date('Y');

        return '<!DOCTYPE html><html lang="fr" xmlns="http://www.w3.org/1999/xhtml"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
            . '<meta http-equiv="X-UA-Compatible" content="IE=edge"><meta name="color-scheme" content="light only"><meta name="supported-color-schemes" content="light only">'
            . '<title>' . self::esc($subject) . '</title></head>'
            . '<body style="margin:0;padding:0;background:#f4f0ff;-webkit-text-size-adjust:100%">'
            // Texte d'aperçu (visible dans la liste des e-mails, caché dans le message)
            . '<div style="display:none;max-height:0;max-width:0;overflow:hidden;opacity:0;font-size:1px;line-height:1px;color:#f4f0ff">' . self::esc($pre) . str_repeat('&#8199;&zwnj;', 20) . '</div>'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f0ff"><tr><td align="center" style="padding:24px 12px">'
            . '<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="width:100%;max-width:600px">'

            // En-tête avec logo
            . '<tr><td bgcolor="#7c3aed" style="background:#7c3aed;background-image:linear-gradient(135deg,#5b21b6 0%,#7c3aed 55%,#d946ef 100%);border-radius:20px 20px 0 0;padding:26px 30px">'
            . '<table role="presentation" cellpadding="0" cellspacing="0"><tr>'
            . '<td valign="middle" style="padding-right:14px"><a href="' . self::esc($site) . '" target="_blank"><img src="' . self::LOGO_PLACEHOLDER . '" width="46" height="46" alt="' . $siteName . '" style="display:block;border:0;outline:none;width:46px;height:46px"></a></td>'
            . '<td valign="middle" style="font-family:' . $f . '"><div style="font-size:24px;line-height:1.1;font-weight:800;letter-spacing:-.4px;color:#ffffff">' . $siteName . '</div>'
            . '<div style="font-size:12px;line-height:1.4;color:#eadcff;padding-top:3px">La marketplace sénégalaise · livraison partout au Sénégal</div></td>'
            . '</tr></table></td></tr>'

            // Contenu
            . '<tr><td style="background:#ffffff;border-left:1px solid #e9e1fb;border-right:1px solid #e9e1fb;padding:32px 30px 20px;font-family:' . $f . '">' . $body . '</td></tr>'

            // Pied de page
            . '<tr><td style="background:#faf7ff;border:1px solid #e9e1fb;border-top:0;border-radius:0 0 20px 20px;padding:22px 30px;text-align:center;font-family:' . $f . ';font-size:12px;line-height:1.7;color:#8a84a3">'
            . '<a href="' . self::esc($site) . '" target="_blank" style="color:#7c3aed;font-weight:700;text-decoration:none">Visiter la boutique</a>'
            . '<br>Vous recevez cet e-mail car vous avez un compte ou une commande sur ' . $siteName . '.'
            . '<br>Merci de ne pas répondre directement à ce message.'
            . '<br><span style="color:#b3aecb">© ' . $year . ' ' . $siteName . '</span>'
            . '</td></tr>'
            . '</table></td></tr></table></body></html>';
    }
}
