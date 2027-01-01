<?php
namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use App\Support\RecentlyViewed;

class ShopController extends Controller
{
    public function index()
    {
        $query = Product::active()->available()->with(['category', 'seller', 'variants']);

        if (request('category')) {
            $query->byCategory(request('category'));
        }
        // Recherche multi-mots : chaque mot doit se retrouver dans le nom, la description, la catégorie ou la boutique
        if ($s = trim((string) request('search'))) {
            foreach (array_slice(preg_split('/\s+/u', $s), 0, 6) as $word) {
                $like = '%' . addcslashes($word, '%_\\') . '%';
                $query->where(function ($q) use ($like) {
                    $q->where('name', 'like', $like)->orWhere('description', 'like', $like)
                      ->orWhereHas('category', fn ($c) => $c->where('name', 'like', $like))
                      ->orWhereHas('seller', fn ($u) => $u->where('shop_name', 'like', $like)->orWhere('name', 'like', $like));
                });
            }
        }
        if ($city = trim((string) request('city'))) {
            $query->whereHas('seller', fn ($u) => $u->where('city', $city));
        }
        if (is_numeric(request('min'))) {
            $query->where('price', '>=', (float) request('min'));
        }
        if (is_numeric(request('max'))) {
            $query->where('price', '<=', (float) request('max'));
        }
        if (request('seller')) {
            $query->where('seller_id', (int) request('seller'));
        }

        switch (request('sort', 'latest')) {
            case 'price_asc':  $query->orderBy('price', 'asc'); break;
            case 'price_desc': $query->orderBy('price', 'desc'); break;
            case 'name':       $query->orderBy('name', 'asc'); break;
            default:
                // Par défaut avec une recherche : les noms qui correspondent d'abord, puis les plus récents
                if (! empty($s)) {
                    $query->orderByRaw('CASE WHEN name LIKE ? THEN 0 ELSE 1 END', ['%' . $s . '%']);
                }
                $query->latest();
                break;
        }

        $products   = $query->paginate(12)->withQueryString();
        $categories = Category::withCount(['products' => fn ($q) => $q->where('is_active', true)->where('is_blocked', false)->where('is_available', true)])
            ->orderBy('name')->get();
        $allCount   = Product::active()->available()->count();
        $sellers    = User::where('role', 'vendeur')
            ->whereHas('products', fn ($q) => $q->where('is_active', true)->where('is_blocked', false))
            ->orderBy('shop_name')->get();

        $cities = \Illuminate\Support\Facades\Schema::hasColumn('users', 'city')
            ? User::where('role', 'vendeur')->whereNotNull('city')->where('city', '!=', '')->whereHas('products', fn ($q) => $q->where('is_active', true)->where('is_blocked', false))->distinct()->orderBy('city')->pluck('city')
            : collect();

        return view('shop.index', compact('products', 'categories', 'allCount', 'sellers', 'cities'));
    }

    public function show(Product $product)
    {
        $user = auth()->user();
        $canSeeHidden = $user && ($user->isAdmin() || (int) $product->seller_id === (int) $user->id);
        abort_unless($product->is_visible || $canSeeHidden, 404);

        $product->load(['category', 'seller', 'variants', 'images']);

        // Produits similaires : même catégorie d'abord, puis même boutique ; les prix les plus proches en premier
        $related = Product::active()->available()
            ->where('id', '!=', $product->id)
            ->where(fn ($q) => $q->where('category_id', $product->category_id)->orWhere('seller_id', $product->seller_id))
            ->with(['category', 'seller', 'variants'])
            ->orderByRaw('CASE WHEN category_id = ? THEN 0 ELSE 1 END', [$product->category_id])
            ->orderByRaw('ABS(price - ?)', [(float) $product->price])
            ->take(8)->get();

        RecentlyViewed::push($product->id);
        \App\Support\ProductViews::record($product);
        $recent = RecentlyViewed::products($product->id, 6);

        $reviews = Review::with('user')->where('product_id', $product->id)->where('is_hidden', false)->latest()->take(10)->get();
        $distribution = Review::where('product_id', $product->id)->where('is_hidden', false)
            ->selectRaw('rating, COUNT(*) as c')->groupBy('rating')->pluck('c', 'rating');

        $onVacation = $product->seller && $product->seller->on_vacation;
        $questions  = \Illuminate\Support\Facades\Schema::hasTable('product_questions')
            ? \App\Models\ProductQuestion::with('user')->where('product_id', $product->id)->visible()->latest()->take(15)->get()
            : collect();

        return view('shop.show', compact('product', 'related', 'recent', 'reviews', 'distribution', 'onVacation', 'questions'));
    }
}
