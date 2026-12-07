<?php
namespace App\Console\Commands;

use App\Models\Order;
use Illuminate\Console\Command;

class RecalcCourierFees extends Command
{
    protected $signature = 'orders:recalc-courier-fees {--apply : Enregistrer les corrections (sans cette option : simple simulation)}';
    protected $description = 'Recalcule le gain du livreur des livraisons déjà terminées qui ont des frais de zone (avant : montant fixe)';

    public function handle(): int
    {
        $orders = Order::where('status', 'delivered')->where('delivery_fee', '>', 0)->get()
            ->filter(fn ($o) => (int) $o->courier_fee !== $o->courier_earning);

        if ($orders->isEmpty()) {
            $this->info('Rien à corriger.');
            return self::SUCCESS;
        }

        $this->table(['Commande', 'Zone', 'Frais payés', 'Gain enregistré', 'Gain corrigé'],
            $orders->map(fn ($o) => [$o->order_number, $o->delivery_zone, $o->delivery_fee, (int) $o->courier_fee, $o->courier_earning])->all());

        if ($this->option('apply')) {
            foreach ($orders as $o) {
                $o->update(['courier_fee' => $o->courier_earning]);
            }
            $this->info($orders->count() . ' livraison(s) corrigée(s).');
        } else {
            $this->warn('Simulation seulement. Ajoutez --apply pour enregistrer.');
        }

        return self::SUCCESS;
    }
}
