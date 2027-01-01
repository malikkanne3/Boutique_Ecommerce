<?php
namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Favorite;
use App\Models\Order;
use App\Models\Product;
use App\Support\Cart;
use App\Support\RecentlyViewed;
use App\Support\Stats;

class ClientDashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $id = $user->id;

        $stats = [
            'orders'    => Order::where('user_id', $id)->count(),
            'active'    => Order::where('user_id', $id)->whereIn('status', Order::ACTIVE)->count(),
            'delivered' => Order::where('user_id', $id)->where('status', 'delivered')->count(),
            'spent'     => (float) Order::where('user_id', $id)->where('status', '!=', 'cancelled')->sum('total_amount'),
            'favorites' => Favorite::where('user_id', $id)->count(),
            'cart'      => Cart::count(),
        ];

        // Dépenses sur 6 mois + activité des 14 derniers jours (mini-graphique)
        $valid = Order::where('user_id', $id)->where('status', '!=', 'cancelled');
        $monthly = (clone $valid)->where('created_at', '>=', now()->subMonths(5)->startOfMonth())->get(['total_amount', 'created_at'])
            ->groupBy(fn ($o) => $o->created_at->format('Y-m'));
        $spend = ['labels' => [], 'values' => []];
        for ($i = 5; $i >= 0; $i--) {
            $m = now()->subMonths($i);
            $spend['labels'][] = $m->locale('fr')->translatedFormat('M');
            $spend['values'][] = (float) $monthly->get($m->format('Y-m'), collect())->sum('total_amount');
        }
        $recent14 = (clone $valid)->where('created_at', '>=', now()->subDays(13)->startOfDay())->get(['total_amount', 'created_at']);
        $sparkOrders = Stats::bucket($recent14, 14)['values'];
        $sparkSpend  = Stats::bucket($recent14, 14, 'total_amount')['values'];

        $recent = Order::with(['products', 'seller'])->where('user_id', $id)->latest()->take(5)->get();

        $tracking = Order::with(['products', 'seller', 'livreur'])
            ->where('user_id', $id)->whereIn('status', Order::ACTIVE)->latest()->first();

        $suggestions = Product::active()->available()->with(['category', 'seller', 'variants'])->inRandomOrder()->take(4)->get();
        $recentlyViewed = RecentlyViewed::products(null, 8);

        return view('client.dashboard', compact('stats', 'spend', 'sparkOrders', 'sparkSpend', 'recent', 'tracking', 'suggestions', 'recentlyViewed'));
    }
}
