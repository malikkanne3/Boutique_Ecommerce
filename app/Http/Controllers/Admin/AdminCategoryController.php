<?php
namespace App\Http\Controllers\Admin;

use App\Support\Activity;
use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Support\Str;

class AdminCategoryController extends Controller
{
    public function index()
    {
        $categories = Category::withCount('products')->paginate(20);
        return view('admin.categories.index', compact('categories'));
    }

    public function create()
    {
        return view('admin.categories.create');
    }

    public function store()
    {
        $data = request()->validate([
            'name'        => 'required|string|max:255',
            'description' => 'nullable|string',
            'image'       => 'nullable|image|max:8192',
            'color'       => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ]);
        $data['slug'] = Str::slug($data['name']);
        unset($data['image']);
        if (! \Illuminate\Support\Facades\Schema::hasColumn('categories', 'color')) {
            unset($data['color']); // tant que la migration n'est pas lancée
        }
        if (request()->hasFile('image')) {
            $data['image'] = \App\Support\ImageOptimizer::store(request()->file('image'), 'categories', 'avatar');
        }
        $c = Category::create($data);
        Activity::log('category.create', "Catégorie créée : {$c->name}", $c);
        return redirect()->route('admin.categories.index')->with('success', 'Catégorie créée !');
    }

    public function edit(Category $category)
    {
        return view('admin.categories.edit', compact('category'));
    }

    public function update(Category $category)
    {
        $data = request()->validate([
            'name'        => 'required|string|max:255',
            'description' => 'nullable|string',
            'image'       => 'nullable|image|max:8192',
            'color'       => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ]);
        $data['slug'] = Str::slug($data['name']);
        unset($data['image']);
        if (! \Illuminate\Support\Facades\Schema::hasColumn('categories', 'color')) {
            unset($data['color']); // tant que la migration n'est pas lancée
        }
        if (request()->hasFile('image')) {
            if ($category->image) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($category->image);
            }
            $data['image'] = \App\Support\ImageOptimizer::store(request()->file('image'), 'categories', 'avatar');
        } elseif (request()->boolean('remove_image') && $category->image) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($category->image);
            $data['image'] = null;
        }
        $category->update($data);
        Activity::log('category.update', "Catégorie modifiée : {$category->name}", $category);
        return redirect()->route('admin.categories.index')->with('success', 'Catégorie mise à jour !');
    }

    public function destroy(Category $category)
    {
        Activity::log('category.delete', "Catégorie supprimée : {$category->name}", $category);
        $category->delete();
        return redirect()->route('admin.categories.index')->with('success', 'Catégorie supprimée.');
    }

    public function show(Category $category)
    {
        return redirect()->route('admin.categories.edit', $category);
    }
}