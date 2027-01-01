<?php
namespace App\Support;

use App\Models\Order;

/** Facture au format PDF : logos E-Shop SN et boutique concernée, parties, articles, livraison, total, paiement. */
class InvoicePdf
{
    private const INK    = [29, 20, 55];
    private const MUTED  = [138, 132, 163];
    private const BODY   = [74, 68, 104];
    private const ACCENT = [124, 58, 237];
    private const LINE   = [230, 221, 251];

    private static function money($n): string
    {
        return number_format((float) $n, 0, ',', ' ') . ' FCFA';
    }

    public static function filename(Order $order): string
    {
        return 'Facture-' . preg_replace('/[^A-Za-z0-9_-]+/', '-', $order->order_number) . '.pdf';
    }

    public static function render(Order $order): string
    {
        $order->loadMissing(['products', 'seller']);
        $pdf = new SimplePdf('Facture ' . $order->order_number);

        $hasEshop = $pdf->registerImage('LogoEshop', SimplePdf::jpegFromFile(public_path('images/logo-mail.png'), 520));
        $hasShop  = $order->shop_logo_file ? $pdf->registerImage('LogoShop', SimplePdf::jpegFromFile($order->shop_logo_file, 300)) : false;

        $L = 40.0;                         // marge gauche
        $R = SimplePdf::W - 40.0;          // bord droit
        $CW = $R - $L;                     // largeur utile
        $y = 40.0;

        /* ---------- En-tête : logo E-Shop SN | logo + nom de la boutique | FACTURE ---------- */
        $x = $L;
        if ($hasEshop) {
            $h = $pdf->image('LogoEshop', $x, $y, 118);
            $x += 118 + 14;
            $headH = max($h, 44);
        } else {
            $pdf->text($x, $y + 20, 'E-Shop SN', 20, true, self::ACCENT);
            $x += 100;
            $headH = 44;
        }
        $pdf->line($x, $y + 2, $x, $y + 42, self::LINE, 1);
        $x += 14;
        if ($hasShop) {
            $pdf->rect($x - 1, $y - 1, 46, 46, [255, 255, 255], self::LINE, .8, 9);
            $pdf->image('LogoShop', $x + 1, $y + 1, 42, 42);
            $x += 56;
        }
        $shopLines = $pdf->wrap($order->seller_name, max(80, $R - 190 - $x), 11, true);
        $sy = $y + 22 - (count($shopLines) - 1) * 6.5;
        foreach (array_slice($shopLines, 0, 2) as $i => $ln) {
            $pdf->text($x, $sy + $i * 13, $ln, 11, true, self::INK);
        }
        $pdf->text($x, $y + 38, 'Boutique', 8, false, self::MUTED);

        $pdf->text($R - 170, $y + 20, 'FACTURE', 22, true, self::INK, 'R', 170);
        $pdf->text($R - 170, $y + 34, 'N° FAC-' . $order->order_number, 9, false, self::MUTED, 'R', 170);
        $pdf->text($R - 170, $y + 46, $order->created_at->format('d/m/Y'), 9, false, self::MUTED, 'R', 170);

        $y += $headH + 14;
        $pdf->rect($L, $y, $CW, 3, self::ACCENT);
        $y += 26;

        /* ---------- Parties ---------- */
        $colW = ($CW - 24) / 3;
        $seller = $order->seller;
        $blocks = [
            ['VENDEUR', [[$order->seller_name, true], [$seller ? (string) $seller->address : 'Dakar, Sénégal', false], [$seller ? (string) $seller->phone : '', false]]],
            ['FACTURÉ À', [[$order->customer_name, true], [(string) $order->customer_phone, false], [(string) $order->shipping_address, false]]],
            ['COMMANDE', [[$order->order_number, true], [$order->payment_label, false]]],
        ];
        $maxH = 0;
        foreach ($blocks as $i => [$title, $rows]) {
            $bx = $L + $i * ($colW + 12);
            $by = $y;
            $pdf->text($bx, $by, $title, 8, true, self::ACCENT);
            $by += 14;
            foreach ($rows as [$txt, $bold]) {
                if (trim($txt) === '') {
                    continue;
                }
                $by += $pdf->paragraph($bx, $by, $txt, $colW, 10, $bold, $bold ? self::INK : self::BODY);
            }
            $maxH = max($maxH, $by - $y);
        }
        // pastille de paiement sous le bloc « Commande »
        $paid = $order->payment_status === 'paid';
        $bx = $L + 2 * ($colW + 12);
        $bw = $pdf->width($paid ? 'PAYÉE' : 'À RÉGLER', 8, true) + 18;
        $pdf->rect($bx, $y + 14 + 12 * 2 + 8, $bw, 16, $paid ? [209, 250, 229] : [254, 243, 199], null, .5, 8);
        $pdf->text($bx, $y + 14 + 12 * 2 + 19.5, $paid ? 'PAYÉE' : 'À RÉGLER', 8, true, $paid ? [4, 120, 87] : [180, 83, 9], 'C', $bw);
        $y += max($maxH, 70) + 18;

        /* ---------- Articles ---------- */
        $cName = $CW - 70 - 90 - 90;
        $header = function (SimplePdf $p, float $yy) use ($L, $CW, $cName) {
            $p->rect($L, $yy, $CW, 22, [247, 243, 255], null, .5, 6);
            $p->text($L + 10, $yy + 14.5, 'DÉSIGNATION', 8, true, self::MUTED);
            $p->text($L + $cName, $yy + 14.5, 'QTÉ', 8, true, self::MUTED, 'C', 70);
            $p->text($L + $cName + 70, $yy + 14.5, 'PRIX', 8, true, self::MUTED, 'R', 90 - 10);
            $p->text($L + $cName + 160, $yy + 14.5, 'TOTAL', 8, true, self::MUTED, 'R', 90 - 10);
        };
        $header($pdf, $y);
        $y += 30;

        foreach ($order->products as $p) {
            $opt = trim(($p->pivot->size ? 'Taille ' . $p->pivot->size : '') . '  ' . ($p->pivot->color ? 'Couleur ' . $p->pivot->color : ''));
            $nameLines = $pdf->wrap($p->name, $cName - 14, 10, true);
            $rowH = count($nameLines) * 13 + ($opt !== '' ? 12 : 0) + 12;

            if ($y + $rowH > SimplePdf::H - 130) {          // nouvelle page si besoin
                $pdf->addPage();
                $y = 50;
                $header($pdf, $y);
                $y += 30;
            }
            foreach ($nameLines as $i => $ln) {
                $pdf->text($L + 10, $y + 9 + $i * 13, $ln, 10, true, self::INK);
            }
            if ($opt !== '') {
                $pdf->text($L + 10, $y + 9 + count($nameLines) * 13, $opt, 8, false, self::MUTED);
            }
            $mid = $y + 9;
            $pdf->text($L + $cName, $mid, (string) (int) $p->pivot->quantity, 10, false, self::BODY, 'C', 70);
            $pdf->text($L + $cName + 70, $mid, self::money($p->pivot->price), 10, false, self::BODY, 'R', 80);
            $pdf->text($L + $cName + 160, $mid, self::money($p->pivot->price * $p->pivot->quantity), 10, true, self::INK, 'R', 80);
            $y += $rowH;
            $pdf->line($L, $y - 5, $R, $y - 5, self::LINE, .6);
        }

        /* ---------- Totaux ---------- */
        if ($y + 110 > SimplePdf::H - 70) {
            $pdf->addPage();
            $y = 50;
        }
        $y += 8;
        $tx = $R - 230;
        $row = function (string $label, string $value, bool $strong = false) use (&$y, $pdf, $tx) {
            if ($strong) {
                $pdf->line($tx, $y - 4, $tx + 230, $y - 4, self::INK, 1.4);
                $y += 10;
            }
            $pdf->text($tx, $y, $label, $strong ? 11 : 10, $strong, $strong ? self::INK : self::BODY);
            $pdf->text($tx, $y, $value, $strong ? 13 : 10, true, $strong ? self::ACCENT : self::INK, 'R', 230);
            $y += $strong ? 18 : 17;
        };
        $row('Sous-total articles', self::money($order->items_total));
        if ($order->discount_amount > 0) {
            $row('Réduction' . ($order->coupon_code ? ' (' . $order->coupon_code . ')' : ''), '- ' . self::money($order->discount_amount));
        }
        if ($order->delivery_zone || $order->delivery_fee > 0) {
            $row('Livraison' . ($order->delivery_zone ? ' (' . $order->delivery_zone . ')' : ''), self::money($order->delivery_fee));
        }
        $row('Total TTC', self::money($order->total_amount), true);

        /* ---------- Pied de page + numérotation ---------- */
        $total = $pdf->pageCount();
        for ($i = 0; $i < $total; $i++) {
            $pdf->page($i);
            $pdf->line($L, SimplePdf::H - 56, $R, SimplePdf::H - 56, self::LINE, .8);
            $pdf->text($L, SimplePdf::H - 40, 'Facture générée par E-Shop SN · Merci pour votre confiance.', 8.5, false, self::MUTED);
            $pdf->text($R - 120, SimplePdf::H - 40, 'Page ' . ($i + 1) . ' / ' . $total, 8.5, false, self::MUTED, 'R', 120);
        }

        return $pdf->output();
    }
}
