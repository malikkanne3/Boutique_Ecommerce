<?php
namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class MailTest extends Command
{
    protected $signature = 'mail:test {email : Adresse qui recevra le mail de test}';
    protected $description = 'Envoie un mail de test et affiche la vraie erreur en cas d\'échec';

    public function handle(): int
    {
        $this->table(['Réglage', 'Valeur'], [
            ['Mailer',      config('mail.default')],
            ['Hôte',        config('mail.mailers.smtp.host')],
            ['Port',        config('mail.mailers.smtp.port')],
            ['Utilisateur', config('mail.mailers.smtp.username')],
            ['Mot de passe', config('mail.mailers.smtp.password') ? 'défini (' . strlen((string) config('mail.mailers.smtp.password')) . ' caractères)' : 'VIDE'],
            ['Expéditeur',  config('mail.from.address')],
        ]);

        if (config('mail.default') === 'log') {
            $this->warn('MAIL_MAILER=log : les mails sont seulement écrits dans storage/logs/laravel.log, rien n\'est envoyé.');
        }

        try {
            $html = \App\Support\MailTemplate::render('Test e-mail E-Shop SN',
                '<h2>Test réussi ✅</h2><p>Si vous lisez ce message, l\'envoi de mails fonctionne : le logo, les couleurs et les boutons ci-dessous sont ceux de vos vrais e-mails.</p>'
                . \App\Support\MailTemplate::note('Pensez à vérifier aussi vos <b>spams</b> et à valider l\'adresse d\'expédition dans Brevo.', 'info')
                . \App\Support\MailTemplate::button(url('/'), 'Ouvrir E-Shop SN'));
            \App\Helpers\BrevoMail::deliver($this->argument('email'), null, 'Test e-mail E-Shop SN', $html);
        } catch (\Throwable $e) {
            $this->error('ÉCHEC : ' . $e->getMessage());
            $this->line('Causes fréquentes : identifiants SMTP faux, expéditeur non validé dans Brevo, port 587 bloqué, cache de config non vidé.');
            return self::FAILURE;
        }

        $this->info('Mail accepté par le serveur SMTP. Vérifiez la boîte de réception ET les spams.');
        return self::SUCCESS;
    }
}
