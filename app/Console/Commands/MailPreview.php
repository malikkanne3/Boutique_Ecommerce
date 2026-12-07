<?php
namespace App\Console\Commands;

use App\Models\Order;
use App\Support\MailTemplate;
use Illuminate\Console\Command;

class MailPreview extends Command
{
    protected $signature = 'mail:preview';
    protected $description = 'Génère un aperçu de vos e-mails (logo, couleurs, récapitulatif de commande) à ouvrir dans le navigateur';

    public function handle(): int
    {
        $order   = Order::with('products')->latest('id')->first();
        $content = '<h2>Aperçu de vos e-mails</h2><p>Voici le rendu des messages envoyés par E-Shop SN : en-tête avec logo, textes, boutons et récapitulatif de commande.</p>';
        if ($order) {
            $content .= MailTemplate::orderSummary($order)
                . ($order->whatsapp_pay_url ? MailTemplate::whatsappButton($order->whatsapp_pay_url) : '');
        }
        $content .= MailTemplate::note('Ceci est un encadré d\'information.', 'info')
            . MailTemplate::note('Ceci est un encadré d\'avertissement.', 'warn')
            . '<h3>Code de livraison</h3>' . MailTemplate::code('4821', 'Ne le donnez qu\'à la réception de votre colis')
            . MailTemplate::button(url('/'), 'Ouvrir E-Shop SN');

        $logo = public_path('images/mail-logo-white.png');
        $src  = is_file($logo) ? 'data:image/png;base64,' . base64_encode(file_get_contents($logo)) : '';
        $html = str_replace(MailTemplate::LOGO_PLACEHOLDER, $src, MailTemplate::render('Aperçu', $content));

        $path = storage_path('app/mail-preview.html');
        file_put_contents($path, $html);
        $this->info('Aperçu créé : ' . $path);
        $this->line('Double-cliquez sur ce fichier pour l\'ouvrir dans votre navigateur.');

        return self::SUCCESS;
    }
}
