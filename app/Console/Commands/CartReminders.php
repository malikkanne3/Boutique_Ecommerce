<?php
namespace App\Console\Commands;

use App\Services\AbandonedCart;
use Illuminate\Console\Command;

class CartReminders extends Command
{
    protected $signature = 'shop:cart-reminders {--limit=50 : nombre maximal de relances}';
    protected $description = 'Envoie une relance (notification + e-mail) aux clients qui ont des articles oubliés dans leur panier';

    public function handle(): int
    {
        $n = AbandonedCart::run((int) $this->option('limit'));
        $this->info("{$n} relance(s) envoyée(s).");

        return self::SUCCESS;
    }
}
