<?php
namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Support\RecentlyViewed;

class HomeController extends Controller
{
    public function index()
    {
        $categories = Category::withCount(['products' => fn ($q) => $q->where('is_active', true)->where('is_blocked', false)])
            ->orderBy('name')->get();

        $featured    = Product::active()->available()->with(['category', 'seller', 'variants'])->latest()->take(8)->get();
        $newProducts = Product::active()->available()->with(['category', 'seller', 'variants'])->latest()->skip(8)->take(8)->get();

        $shops = User::where('role', 'vendeur')
            ->whereHas('products', fn ($q) => $q->where('is_active', true)->where('is_blocked', false))
            ->withCount(['products' => fn ($q) => $q->where('is_active', true)->where('is_blocked', false)])
            ->take(6)->get();

        $promos = Product::active()->available()->with(['category', 'seller', 'variants'])->latest()->take(60)->get()
            ->filter(fn ($p) => $p->is_on_sale)->take(4);

        $recent = RecentlyViewed::products(null, 6);

        return view('home', compact('categories', 'featured', 'newProducts', 'shops', 'recent', 'promos'));
    }
}
