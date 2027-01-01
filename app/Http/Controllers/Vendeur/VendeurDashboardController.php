<?php
namespace App\Http\Controllers\Vendeur;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Support\Stats;
use Illuminate\Support\Facades\DB;

class VendeurDashboardController extends Controller
{
    public function index()
    {
        $me = auth()->user();
        $id = $me->id;

        $range    = in_array((int) request('range'), [7, 30, 90], true) ? (int) request('range') : 30;
        $from     = now()->subDays($range - 1)->startOfDay();
        $prevFrom = now()->subDays(2 * $range - 1)->startOfDay();
        $prevTo   = $from->copy()->subSecond();

        $valid = fn () => Order::where('seller_id', $id)->where('status', '!=', 'cancelled');
        $cur  = $valid()->where('created_at', '>=', $from)->get(['total_amount', 'created_at']);
        $prev = $valid()->whereBetween('created_at', [$prevFrom, $prevTo])->get(['total_amount']);

        $revenue = (float) $cur->sum('total_amount');
        $orders  = $cur->count();
        $avg     = $orders ? $revenue / $orders : 0;
        $prevAvg = $prev->count() ? (float) $prev->sum('total_amount') / $prev->count() : 0;

        $trends = [
            'revenue' => Stats::trend($revenue, (float) $prev->sum('total_amount')),
            'orders'  => Stats::trend($orders, $prev->count()),
            'avg'     => Stats::trend($avg, $prevAvg),
        ];

        $rev = Stats::bucket($cur, $range, 'total_amount');
        $cnt = Stats::bucket($cur, $range);
        $chart = ['labels' => $rev['labels'], 'revenue' => $rev['values'], 'orders' => $cnt['values']];

        $kpi = compact('revenue', 'orders', 'avg');

        $stats = [
            'pending'   => Order::where('seller_id', $id)->where('status', 'pending')->count(),
            'toship'    => Order::where('seller_id', $id)->whereIn('status', ['confirmed', 'assigned', 'delivering', 'problem'])->count(),
            'incidents' => Order::where('seller_id', $id)->where('status', 'problem')->count(),
            'products'  => Product::where('seller_id', $id)->count(),
            'out'       => Product::where('seller_id', $id)->where('is_available', false)->count(),
            'total'     => Order::where('seller_id', $id)->count(),
        ];

        $statusCounts = Order::where('seller_id', $id)->selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status');
        $delivered = (int) $statusCounts->get('delivered', 0);
        $nonCancelled = (int) $statusCounts->except('cancelled')->sum();
        $deliveredRate = $nonCancelled ? round($delivered / $nonCancelled * 100) : 0;

        $recentOrders = Order::with('user')->where('seller_id', $id)->latest()->take(6)->get();

        $outOfStock = Product::where('seller_id', $id)->where('is_available', false)->latest('updated_at')->take(6)->get();

        $topProducts = DB::table('order_product')
            ->join('orders', 'orders.id', '=', 'order_product.order_id')
            ->join('products', 'products.id', '=', 'order_product.product_id')
            ->where('orders.seller_id', $id)
            ->where('orders.status', '!=', 'cancelled')
            ->select('products.id', 'products.name', DB::raw('SUM(order_product.quantity) as qty'), DB::raw('SUM(order_product.quantity * order_product.price) as revenue'))
            ->groupBy('products.id', 'products.name')
            ->orderByDesc('qty')
            ->limit(5)
            ->get();

        return view('vendeur.dashboard', compact('range', 'kpi', 'trends', 'chart', 'stats', 'statusCounts', 'deliveredRate', 'recentOrders', 'outOfStock', 'topProducts'));
    }

    /** Ouvrir / fermer la boutique tout de suite, ou revenir aux horaires habituels. */
    public function shopStatus()
    {
        $mode = request()->validate(['mode' => 'required|in:open,closed,auto'])['mode'];
        $user = auth()->user();
        $user->update(['shop_override' => $mode === 'auto' ? null : $mode]);

        return back()->with('success', match ($mode) {
            'open'   => 'Votre boutique est affichée « Ouverte » sur votre page boutique.',
            'closed' => 'Votre boutique est affichée « Fermée » sur votre page boutique. Vos clients peuvent toujours commander : pour bloquer les commandes, activez le mode vacances.',
            default  => 'Votre boutique suit de nouveau vos horaires habituels.',
        });
    }

    /** QR code de la boutique (et de chaque produit) à imprimer ou partager. */
    public function qr()
    {
        $user = auth()->user();

        return view('vendeur.qr', [
            'shopUrl'  => route('shops.show', $user),
            'platformUrl' => route('home'),
            'shopName' => $user->display_name,
            'products' => Product::where('seller_id', $user->id)->active()->orderBy('name')->take(100)->get(['id', 'name', 'slug']),
        ]);
    }
}
