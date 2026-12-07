<?php
namespace App\Http\Controllers\Vendeur;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Support\Stats;
use Illuminate\Support\Facades\DB;

/** Statistiques du vendeur : vues, commandes, chiffre d'affaires et taux de conversion par produit. */
class VendeurStatsController extends Controller
{
    private function period(): int
    {
        return in_array((int) request('days'), [7, 30, 90], true) ? (int) request('days') : 30;
    }

    /** @return array{rows:\Illuminate\Support\Collection,totals:array,days:int,since:\Illuminate\Support\Carbon} */
    private function build(): array
    {
        $id    = auth()->id();
        $days  = $this->period();
        $since = now()->subDays($days - 1)->startOfDay();

        $views = DB::table('product_views')
            ->join('products', 'products.id', '=', 'product_views.product_id')
            ->where('products.seller_id', $id)->where('product_views.day', '>=', $since->toDateString())
            ->groupBy('product_views.product_id')
            ->selectRaw('product_views.product_id as pid, SUM(product_views.views) as views')
            ->pluck('views', 'pid');

        $sales = DB::table('order_product')
            ->join('orders', 'orders.id', '=', 'order_product.order_id')
            ->where('orders.seller_id', $id)->where('orders.status', '!=', 'cancelled')
            ->where('orders.created_at', '>=', $since)
            ->groupBy('order_product.product_id')
            ->selectRaw('order_product.product_id as pid, COUNT(DISTINCT orders.id) as orders, SUM(order_product.quantity) as qty, SUM(order_product.quantity * order_product.price) as revenue')
            ->get()->keyBy('pid');

        $rows = Product::with('category')->where('seller_id', $id)->get()->map(function ($p) use ($views, $sales) {
            $v = (int) ($views[$p->id] ?? 0);
            $s = $sales->get($p->id);
            $orders = (int) ($s->orders ?? 0);
            return (object) [
                'product'    => $p,
                'views'      => $v,
                'orders'     => $orders,
                'qty'        => (int) ($s->qty ?? 0),
                'revenue'    => (float) ($s->revenue ?? 0),
                'conversion' => $v > 0 ? round($orders / $v * 100, 1) : null,
            ];
        })->sortByDesc(fn ($r) => [$r->views, $r->revenue])->values();

        $totalViews  = $rows->sum('views');
        $totalOrders = (int) DB::table('orders')->where('seller_id', $id)->where('status', '!=', 'cancelled')->where('created_at', '>=', $since)->count();

        return [
            'rows'   => $rows,
            'days'   => $days,
            'since'  => $since,
            'totals' => [
                'views'      => $totalViews,
                'orders'     => $totalOrders,
                'qty'        => $rows->sum('qty'),
                'revenue'    => $rows->sum('revenue'),
                'conversion' => $totalViews > 0 ? round($totalOrders / $totalViews * 100, 1) : null,
            ],
        ];
    }

    public function index()
    {
        return view('vendeur.stats', $this->build());
    }

    /** Version imprimable : « Imprimer » puis « Enregistrer au format PDF ». */
    public function print()
    {
        return view('vendeur.stats-print', $this->build() + ['seller' => auth()->user()]);
    }

    /** Export CSV (s'ouvre dans Excel : UTF-8 avec BOM, séparateur « ; »). */
    public function export()
    {
        $d    = $this->build();
        $name = 'statistiques-' . now()->format('Y-m-d') . '-' . $d['days'] . 'j.csv';

        return response()->streamDownload(function () use ($d) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Période', $d['since']->format('d/m/Y') . ' au ' . now()->format('d/m/Y')], ';');
            fputcsv($out, [], ';');
            fputcsv($out, ['Produit', 'Catégorie', 'Vues', 'Commandes', 'Quantité vendue', 'Chiffre d\'affaires (FCFA)', 'Conversion (%)'], ';');
            foreach ($d['rows'] as $r) {
                fputcsv($out, [
                    $r->product->name, $r->product->category?->name ?? '', $r->views, $r->orders, $r->qty,
                    (int) $r->revenue, $r->conversion !== null ? str_replace('.', ',', (string) $r->conversion) : '',
                ], ';');
            }
            fputcsv($out, ['TOTAL', '', $d['totals']['views'], $d['totals']['orders'], $d['totals']['qty'], (int) $d['totals']['revenue'],
                $d['totals']['conversion'] !== null ? str_replace('.', ',', (string) $d['totals']['conversion']) : ''], ';');
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
