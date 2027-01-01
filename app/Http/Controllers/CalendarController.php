<?php
namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\Dispute;
use App\Models\Order;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Calendrier global des tableaux de bord vendeur / livreur / admin.
 * GET /calendrier/evenements?month=2026-12  →  événements de la grille du mois (semaines complètes).
 */
class CalendarController extends Controller
{
    public function events(Request $request)
    {
        $user = $request->user();
        $role = $user->isAdmin() ? 'admin' : ($user->isVendeur() ? 'vendeur' : 'livreur');

        try {
            $month = Carbon::createFromFormat('!Y-m', (string) $request->query('month', now()->format('Y-m')));
        } catch (\Throwable $e) {
            $month = now()->startOfMonth();
        }

        $from = $month->copy()->startOfMonth()->startOfWeek(Carbon::MONDAY);
        $to   = $month->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY)->endOfDay();

        $events = match ($role) {
            'vendeur' => $this->vendeur($user, $from, $to),
            'livreur' => $this->livreur($user, $from, $to),
            default   => $this->admin($from, $to),
        };

        usort($events, fn ($a, $b) => [$a['date'], $a['time'] ?? '99:99'] <=> [$b['date'], $b['time'] ?? '99:99']);

        return response()->json([
            'month'  => $month->format('Y-m'),
            'from'   => $from->toDateString(),
            'to'     => $to->toDateString(),
            'legend' => $this->legend($role),
            'events' => $events,
        ]);
    }

    private function legend(string $role): array
    {
        return match ($role) {
            'vendeur' => [['order', 'Commandes', 'info'], ['delivered', 'Livraisons', 'ok'], ['dispute', 'Litiges', 'bad'], ['vacation', 'Vacances', 'accent']],
            'livreur' => [['mission', 'Missions', 'info'], ['delivered', 'Livraisons', 'ok'], ['incident', 'Incidents', 'bad']],
            default   => [['order', 'Commandes', 'info'], ['delivered', 'Livraisons', 'ok'], ['user', 'Inscriptions', 'accent'], ['pending', 'À valider', 'warn'], ['dispute', 'Litiges', 'bad'], ['announcement', 'Annonces', 'accent']],
        };
    }

    private function ev(Carbon $at, string $type, string $icon, string $tone, string $title, ?string $sub = null, ?string $url = null, ?int $amount = null, bool $withTime = true): array
    {
        return [
            'date'   => $at->toDateString(),
            'time'   => $withTime ? $at->format('H:i') : null,
            'type'   => $type,
            'icon'   => $icon,
            'tone'   => $tone,
            'title'  => $title,
            'sub'    => $sub,
            'url'    => $url,
            'amount' => $amount,
        ];
    }

    private function statusTone(string $status): string
    {
        return ['pending' => 'warn', 'delivered' => 'ok', 'cancelled' => 'bad', 'problem' => 'bad'][$status] ?? 'info';
    }

    private function vendeur(User $me, Carbon $from, Carbon $to): array
    {
        $out = [];

        Order::where('seller_id', $me->id)->whereBetween('created_at', [$from, $to])->latest()->limit(400)->get()
            ->each(function ($o) use (&$out) {
                $out[] = $this->ev($o->created_at, 'order', 'bag', $this->statusTone($o->status), 'Commande ' . $o->order_number,
                    $o->customer_name . ' · ' . $o->formatted_total . ' · ' . $o->status_label, route('vendeur.orders.show', $o));
            });

        Order::where('seller_id', $me->id)->where('status', 'delivered')->whereBetween('delivered_at', [$from, $to])->limit(400)->get()
            ->each(function ($o) use (&$out) {
                $out[] = $this->ev($o->delivered_at, 'delivered', 'check2-circle', 'ok', 'Livrée · ' . $o->order_number,
                    $o->customer_name . ' · ' . $o->formatted_total, route('vendeur.orders.show', $o));
            });

        Dispute::where('seller_id', $me->id)->whereBetween('created_at', [$from, $to])->limit(100)->get()
            ->each(function ($d) use (&$out) {
                $out[] = $this->ev($d->created_at, 'dispute', 'exclamation-triangle', 'bad', 'Litige · ' . $d->reason_label,
                    Dispute::STATUSES[$d->status] ?? $d->status, route('disputes.show', $d));
            });

        if ($me->vacation_mode && $me->vacation_until && $me->vacation_until->between($from->copy()->startOfDay(), $to)) {
            $out[] = $this->ev($me->vacation_until->copy(), 'vacation', 'umbrella', 'accent', 'Fin du mode vacances', 'Votre boutique rouvre', route('profile.edit'), null, false);
        }

        return $out;
    }

    private function livreur(User $me, Carbon $from, Carbon $to): array
    {
        $out = [];

        Order::where('livreur_id', $me->id)->whereIn('status', ['assigned', 'delivering'])->whereBetween('updated_at', [$from, $to])->limit(300)->get()
            ->each(function ($o) use (&$out) {
                $out[] = $this->ev($o->updated_at, 'mission', $o->status === 'delivering' ? 'bicycle' : 'box-seam', 'info',
                    ($o->status === 'delivering' ? 'En cours · ' : 'À accepter · ') . $o->order_number,
                    $o->customer_name . ' · ' . \Illuminate\Support\Str::limit((string) $o->shipping_address, 42), route('livreur.dashboard'));
            });

        Order::where('livreur_id', $me->id)->where('status', 'delivered')->whereBetween('delivered_at', [$from, $to])->limit(400)->get()
            ->each(function ($o) use (&$out) {
                $out[] = $this->ev($o->delivered_at, 'delivered', 'check2-circle', 'ok', 'Livrée · ' . $o->order_number,
                    $o->customer_name . ' · +' . number_format((int) $o->courier_fee, 0, ',', ' ') . ' FCFA', route('livreur.history'), (int) $o->courier_fee);
            });

        Order::where('livreur_id', $me->id)->where('status', 'problem')->whereBetween('incident_at', [$from, $to])->limit(100)->get()
            ->each(function ($o) use (&$out) {
                $out[] = $this->ev($o->incident_at, 'incident', 'exclamation-octagon', 'bad', 'Incident · ' . $o->order_number,
                    $o->incident_label ?: 'Problème de livraison', route('livreur.dashboard'));
            });

        return $out;
    }

    private function admin(Carbon $from, Carbon $to): array
    {
        $out = [];

        $orders = Order::whereBetween('created_at', [$from, $to])
            ->select(DB::raw('DATE(created_at) as d'), DB::raw('COUNT(*) as c'), DB::raw('COALESCE(SUM(total_amount),0) as s'))->groupBy('d')->get();
        foreach ($orders as $r) {
            $out[] = $this->ev(Carbon::parse($r->d), 'order', 'bag', 'info', $r->c . ' commande' . ($r->c > 1 ? 's' : ''),
                'Total ' . number_format((int) $r->s, 0, ',', ' ') . ' FCFA', route('admin.orders.index'), (int) $r->s, false);
        }

        $delivered = Order::where('status', 'delivered')->whereBetween('delivered_at', [$from, $to])
            ->select(DB::raw('DATE(delivered_at) as d'), DB::raw('COUNT(*) as c'))->groupBy('d')->get();
        foreach ($delivered as $r) {
            $out[] = $this->ev(Carbon::parse($r->d), 'delivered', 'check2-circle', 'ok', $r->c . ' livraison' . ($r->c > 1 ? 's' : '') . ' terminée' . ($r->c > 1 ? 's' : ''),
                null, route('admin.orders.index', ['status' => 'delivered']), null, false);
        }

        $users = User::whereBetween('created_at', [$from, $to])
            ->select(DB::raw('DATE(created_at) as d'), 'role', DB::raw('COUNT(*) as c'))->groupBy('d', 'role')->get()->groupBy('d');
        foreach ($users as $d => $rows) {
            $n = $rows->sum('c');
            $detail = $rows->map(fn ($r) => $r->c . ' ' . strtolower(User::ROLES[$r->role] ?? $r->role))->implode(', ');
            $out[] = $this->ev(Carbon::parse($d), 'user', 'person-plus', 'accent', $n . ' inscription' . ($n > 1 ? 's' : ''), $detail, route('admin.users.index'), null, false);
        }

        User::where('role', 'vendeur')->where('status', 'pending')->whereBetween('created_at', [$from, $to])->limit(60)->get()
            ->each(function ($u) use (&$out) {
                $out[] = $this->ev($u->created_at, 'pending', 'hourglass-split', 'warn', 'Demande vendeur', $u->display_name, route('admin.users.show', $u));
            });

        Dispute::whereBetween('created_at', [$from, $to])->limit(100)->get()
            ->each(function ($d) use (&$out) {
                $out[] = $this->ev($d->created_at, 'dispute', 'exclamation-triangle', 'bad', 'Litige · ' . $d->reason_label, Dispute::STATUSES[$d->status] ?? $d->status, route('disputes.show', $d));
            });

        Announcement::whereBetween('created_at', [$from, $to])->limit(60)->get()
            ->each(function ($a) use (&$out) {
                $out[] = $this->ev($a->created_at, 'announcement', 'megaphone', 'accent', 'Annonce · ' . \Illuminate\Support\Str::limit($a->title, 40), $a->audience_label ?? null, route('admin.announcements.index'));
            });

        return $out;
    }
}
