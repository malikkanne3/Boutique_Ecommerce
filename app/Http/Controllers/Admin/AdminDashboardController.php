<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Dispute;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Support\Stats;
use Illuminate\Support\Facades\DB;

class AdminDashboardController extends Controller
{
    public function index()
    {
        \App\Support\Backup::runIfDue(24); // sauvegarde quotidienne automatique

        $range    = in_array((int) request('range'), [7, 30, 90], true) ? (int) request('range') : 30;
        $from     = now()->subDays($range - 1)->startOfDay();
        $prevFrom = now()->subDays(2 * $range - 1)->startOfDay();
        $prevTo   = $from->copy()->subSecond();

        $valid = fn () => Order::where('status', '!=', 'cancelled');
        $cur  = $valid()->where('created_at', '>=', $from)->get(['total_amount', 'created_at']);
        $prev = $valid()->whereBetween('created_at', [$prevFrom, $prevTo])->get(['total_amount']);

        $revenue = (float) $cur->sum('total_amount');
        $orders  = $cur->count();
        $avg     = $orders ? $revenue / $orders : 0;

        $newUsersCur  = User::where('created_at', '>=', $from)->get(['created_at']);
        $newUsersPrev = User::whereBetween('created_at', [$prevFrom, $prevTo])->count();

        $trends = [
            'revenue' => Stats::trend($revenue, (float) $prev->sum('total_amount')),
            'orders'  => Stats::trend($orders, $prev->count()),
            'users'   => Stats::trend($newUsersCur->count(), $newUsersPrev),
            'avg'     => Stats::trend($avg, $prev->count() ? (float) $prev->sum('total_amount') / $prev->count() : 0),
        ];

        $rev = Stats::bucket($cur, $range, 'total_amount');
        $cnt = Stats::bucket($cur, $range);
        $usr = Stats::bucket($newUsersCur, $range);
        $chart = ['labels' => $rev['labels'], 'revenue' => $rev['values'], 'orders' => $cnt['values']];
        $kpi = ['revenue' => $revenue, 'orders' => $orders, 'avg' => $avg, 'users' => $newUsersCur->count(), 'usersSeries' => $usr['values']];

        $stats = [
            'products'        => Product::count(),
            'clients'         => User::where('role', 'client')->count(),
            'vendeurs'        => User::where('role', 'vendeur')->where('status', 'active')->count(),
            'livreurs'        => User::where('role', 'livreur')->count(),
            'livreurs_dispo'  => User::where('role', 'livreur')->where('is_available', true)->count(),
            'pending'         => Order::where('status', 'pending')->count(),
            'pending_sellers' => User::where('role', 'vendeur')->where('status', 'pending')->count(),
            'escalated'       => Dispute::where('status', 'escalated')->count(),
            'incidents'       => Order::where('status', 'problem')->count(),
        ];

        $statusCounts = Order::selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status');
        $delivered = (int) $statusCounts->get('delivered', 0);
        $nonCancelled = (int) $statusCounts->except('cancelled')->sum();
        $deliveredRate = $nonCancelled ? round($delivered / $nonCancelled * 100) : 0;

        // Meilleurs vendeurs par chiffre d'affaires
        $rows = Order::where('status', '!=', 'cancelled')
            ->selectRaw('seller_id, SUM(total_amount) as revenue, COUNT(*) as cnt')
            ->groupBy('seller_id')->orderByDesc('revenue')->take(5)->get();
        $sellers = User::whereIn('id', $rows->pluck('seller_id')->filter())->get()->keyBy('id');
        $topSellers = $rows->map(function ($r) use ($sellers) {
            $u = $r->seller_id ? $sellers->get($r->seller_id) : null;
            $r->label = $u ? $u->display_name : ($r->seller_id ? 'Vendeur supprimé' : 'Boutique officielle');
            $r->user = $u;
            return $r;
        });

        // Ventes par catégorie sur la période
        $categories = DB::table('order_product')
            ->join('orders', 'orders.id', '=', 'order_product.order_id')
            ->join('products', 'products.id', '=', 'order_product.product_id')
            ->join('categories', 'categories.id', '=', 'products.category_id')
            ->where('orders.status', '!=', 'cancelled')->where('orders.created_at', '>=', $from)
            ->select('categories.name', DB::raw('SUM(order_product.quantity * order_product.price) as revenue'))
            ->groupBy('categories.id', 'categories.name')->orderByDesc('revenue')->limit(6)->get();
        $categoryChart = ['labels' => $categories->pluck('name')->all(), 'values' => $categories->pluck('revenue')->map(fn ($v) => (float) $v)->all()];

        $recentOrders   = Order::with(['user', 'seller'])->latest()->take(6)->get();
        $pendingSellers = User::where('role', 'vendeur')->where('status', 'pending')->latest()->take(4)->get();
        $disputes       = Dispute::with(['order', 'client'])->where('status', 'escalated')->latest()->take(3)->get();
        $newUsers       = User::latest()->take(5)->get();

        return view('admin.dashboard.index', compact('range', 'kpi', 'trends', 'chart', 'stats', 'statusCounts', 'deliveredRate', 'topSellers', 'categoryChart', 'recentOrders', 'pendingSellers', 'disputes', 'newUsers'));
    }
}
