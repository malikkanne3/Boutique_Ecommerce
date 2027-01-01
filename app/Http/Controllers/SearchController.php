<?php
namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;

/** Suggestions de recherche pendant la frappe (produits, catégories, boutiques). */
class SearchController extends Controller
{
    public function suggest()
    {
        $q = trim((string) request('q'));
        if (mb_strlen($q) < 2) {
            return response()->json(['products' => [], 'categories' => [], 'shops' => []]);
        }
        $like = '%' . addcslashes(mb_substr($q, 0, 60), '%_\\') . '%';

        $category = (string) request('category'); // recherche limitée à la catégorie ouverte

        $products = Product::active()->available()->with('seller')
            ->when($category !== '', fn ($w) => $w->byCategory($category))
            ->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('description', 'like', $like))
            ->orderByRaw('CASE WHEN name LIKE ? THEN 0 ELSE 1 END', [$like])->latest()->limit(6)->get()
            ->map(fn ($p) => [
                'name'  => $p->name,
                'price' => $p->formatted_price,
                'img'   => $p->thumb_url,
                'shop'  => $p->seller_name,
                'url'   => route('shop.show', $p),
            ]);

        $categories = Category::where('name', 'like', $like)->orderBy('name')->limit(3)->get()
            ->map(fn ($c) => ['name' => $c->name, 'img' => $c->image_url, 'url' => route('shop.index', ['category' => $c->slug])]);

        $shops = User::where('role', 'vendeur')->where('status', 'active')
            ->where(fn ($w) => $w->where('shop_name', 'like', $like)->orWhere('name', 'like', $like))
            ->limit(3)->get()
            ->map(fn ($u) => ['name' => $u->display_name, 'img' => $u->photo_url, 'url' => route('shops.show', $u)]);

        if ($category !== '') {
            $categories = $shops = [];
        }

        return response()->json(['products' => $products, 'categories' => $categories, 'shops' => $shops]);
    }
}
