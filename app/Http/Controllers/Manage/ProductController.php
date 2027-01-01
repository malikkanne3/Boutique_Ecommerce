<?php
namespace App\Http\Controllers\Manage;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Services\Notifier;
use App\Support\Activity;
use App\Support\ImageOptimizer;
use App\Support\ProductAlerts;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Gestion des produits.
 * - Le vendeur gère SES produits : infos, photos, variantes, disponibilité (disponible / en rupture), réductions.
 *   Il n'y a AUCUN stock chiffré : un produit est simplement disponible ou en rupture.
 * - L'admin modère : il peut uniquement BLOQUER (et débloquer) ou SUPPRIMER un produit.
 *   Il ne peut jamais le modifier, ni en créer.
 */
class ProductController extends Controller
{
    private function isAdmin(): bool
    {
        return auth()->user()->isAdmin();
    }

    private function prefix(): string
    {
        return $this->isAdmin() ? 'admin' : 'vendeur';
    }

    private function scoped()
    {
        $q = Product::query();
        if (! $this->isAdmin()) {
            $q->where('seller_id', auth()->id());
        }
        return $q;
    }

    private function authorizeProduct(Product $product): void
    {
        abort_unless($this->isAdmin() || (int) $product->seller_id === (int) auth()->id(), 403);
    }

    private function rules(): array
    {
        return [
            'name'               => 'required|string|max:255',
            'category_id'        => 'required|exists:categories,id',
            'description'        => 'nullable|string|max:5000',
            'price'              => 'required|numeric|min:0',
            'images'             => 'nullable|array|max:6',
            'images.*'           => 'image|max:12288', // 12 Mo : la photo est réduite automatiquement
            'remove_images'      => 'nullable|array',
            'remove_images.*'    => 'integer',
            'image_url'          => 'nullable|url|max:500',
            'is_active'          => 'nullable',
            'is_available'       => 'nullable',
            'limit_stock'        => 'nullable',
            'stock_qty'          => 'nullable|integer|min:0|max:100000',
            'discount_percent'   => 'nullable|integer|min:1|max:90',
            'discount_starts_at' => 'nullable|date',
            'discount_ends_at'   => 'nullable|date|after_or_equal:discount_starts_at',
            'bulk_min_qty'       => 'nullable|integer|min:2|max:10000',
            'bulk_percent'       => 'nullable|integer|min:1|max:90|required_with:bulk_min_qty',
            'variants'           => 'nullable|array|max:60',
            'variants.*.size'    => 'nullable|string|max:40',
            'variants.*.color'   => 'nullable|string|max:40',
            'variants.*.is_available' => 'nullable|in:0,1',
        ];
    }

    /** Photos : ajout, suppression, photo principale. */
    private function saveImages(Product $product, array $data): void
    {
        $removed = false;
        foreach ($data['remove_images'] ?? [] as $id) {
            $img = $product->images()->find($id);
            if ($img) {
                ImageOptimizer::delete($img->path); // photo + miniature
                $img->delete();
                $removed = true;
            }
        }

        $pos = (int) $product->images()->max('position');
        foreach (request()->file('images', []) ?? [] as $file) {
            $path = ImageOptimizer::store($file, 'products', 'product'); // réduite, compressée, avec miniature
            $product->images()->create(['path' => $path, 'position' => ++$pos]);
        }

        $first = $product->images()->first();
        if ($first) {
            $product->update(['image' => $first->path]);
        } elseif (! empty($data['image_url'])) {
            $product->update(['image' => $data['image_url']]);
        } elseif ($removed) {
            $product->update(['image' => null]);
        }
    }

    /** Variantes (taille/couleur) : mise à jour par combinaison (disponible ou en rupture). */
    private function saveVariants(Product $product, array $rows): void
    {
        $clean = collect($rows)->map(function ($r) {
            $size  = trim((string) ($r['size'] ?? ''));
            $color = trim((string) ($r['color'] ?? ''));
            return [
                'size'         => $size !== '' ? $size : null,
                'color'        => $color !== '' ? $color : null,
                'is_available' => (string) ($r['is_available'] ?? '1') !== '0',
            ];
        })->filter(fn ($r) => $r['size'] || $r['color']);

        $keyOf = fn ($size, $color) => mb_strtolower(($size ?? '') . '|' . ($color ?? ''));

        $existing = $product->variants()->get()->keyBy(fn ($v) => $keyOf($v->size, $v->color));
        $kept = [];

        foreach ($clean as $r) {
            $k = $keyOf($r['size'], $r['color']);
            if (isset($kept[$k])) {
                continue; // doublon
            }
            if ($existing->has($k)) {
                $existing[$k]->update(['is_available' => $r['is_available']]);
            } else {
                $product->variants()->create($r);
            }
            $kept[$k] = true;
        }
        foreach ($existing as $k => $variant) {
            if (! isset($kept[$k])) {
                $variant->delete();
            }
        }

        $product->unsetRelation('variants');
    }

    public function index()
    {
        $query = $this->scoped()->with(['category', 'seller', 'variants'])->latest();

        if ($q = request('search')) {
            $query->where('name', 'like', '%' . $q . '%');
        }
        if ($c = request('category')) {
            $query->where('category_id', $c);
        }
        // Filtre par vendeur : réservé à l'admin
        if ($this->prefix() === 'admin' && ($seller = (int) request('seller'))) {
            $query->where('seller_id', $seller);
        }
        if (request('dispo') === 'out') {
            $query->where('is_available', false);
        }
        if (request('state') === 'inactive') {
            $query->where('is_active', false);
        } elseif (request('state') === 'blocked') {
            $query->where('is_blocked', true);
        }

        $products   = $query->paginate(12)->withQueryString();
        $categories = Category::orderBy('name')->get();

        $summary = [
            'total'    => $this->scoped()->count(),
            'active'   => $this->scoped()->where('is_active', true)->where('is_blocked', false)->count(),
            'out'      => $this->scoped()->where('is_available', false)->count(),
            'inactive' => $this->scoped()->where('is_active', false)->count(),
            'blocked'  => $this->scoped()->where('is_blocked', true)->count(),
        ];

        return view('manage.products.index', ['prefix' => $this->prefix()] + compact('products', 'categories', 'summary'));
    }

    public function create()
    {
        abort_if($this->isAdmin(), 403);

        return view('manage.products.form', [
            'prefix'     => $this->prefix(),
            'product'    => new Product(['is_active' => true, 'is_available' => true]),
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function store()
    {
        abort_if($this->isAdmin(), 403);
        $data = request()->validate($this->rules());

        $payload = Arr::only($data, ['name', 'category_id', 'description', 'price', 'bulk_min_qty', 'bulk_percent']);
        $payload['is_active']    = request()->boolean('is_active');
        $payload['is_available'] = request()->boolean('is_available');
        $payload += $this->stockFields($data, $payload['is_available']);
        $payload['slug']         = Str::slug($data['name']) . '-' . uniqid();
        $payload['seller_id']    = auth()->id();
        $payload += $this->discountFields($data);

        $product = Product::create($payload);
        $this->saveImages($product, $data);
        $this->saveVariants($product, $data['variants'] ?? []);

        return redirect()->route('vendeur.products.index')->with('success', 'Produit créé avec succès !');
    }

    public function edit(Product $product)
    {
        abort_if($this->isAdmin(), 403, 'Un administrateur ne peut pas modifier un produit.');
        $this->authorizeProduct($product);
        $product->load(['variants', 'images']);

        return view('manage.products.form', [
            'prefix'     => $this->prefix(),
            'product'    => $product,
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function update(Product $product)
    {
        abort_if($this->isAdmin(), 403, 'Un administrateur ne peut pas modifier un produit.');
        $this->authorizeProduct($product);
        $data = request()->validate($this->rules());

        $payload = Arr::only($data, ['name', 'category_id', 'description', 'price', 'bulk_min_qty', 'bulk_percent']);
        $payload['is_available'] = request()->boolean('is_available');
        $payload += $this->stockFields($data, $payload['is_available']);
        $payload += $this->discountFields($data);

        // Un produit bloqué par l'administration ne peut pas être republié par son vendeur
        $payload['is_active'] = $product->is_blocked ? $product->is_active : request()->boolean('is_active');

        $was = $product->is_purchasable;
        $product->update($payload);
        $this->saveImages($product, $data);
        $this->saveVariants($product, $data['variants'] ?? []);
        if (! $was) {
            ProductAlerts::dispatch($product);
        }

        return redirect()->route('vendeur.products.index')->with('success', 'Produit mis à jour !');
    }

    private function discountFields(array $data): array
    {
        if (empty($data['discount_percent'])) {
            return ['discount_percent' => null, 'discount_starts_at' => null, 'discount_ends_at' => null];
        }
        return [
            'discount_percent'   => (int) $data['discount_percent'],
            'discount_starts_at' => $data['discount_starts_at'] ?? null,
            'discount_ends_at'   => $data['discount_ends_at'] ?? null,
        ];
    }

    public function destroy(Product $product)
    {
        $this->authorizeProduct($product);
        $product->loadMissing('seller');
        $name = $product->name;
        $product->delete();

        if ($this->isAdmin()) {
            Activity::log('product.delete', "Produit supprimé : « {$name} » (vendeur : {$product->seller_name})", $product);
        }
        if ($this->isAdmin() && $product->seller) {
            Notifier::notify($product->seller_id, '🗑️ Produit supprimé', "L'administration a supprimé votre produit « {$name} ».", 'trash', 'danger', null, auth()->id());
            Notifier::mail($product->seller->email, $product->seller->display_name, 'Votre produit a été supprimé',
                '<h2>Produit supprimé</h2><p>L\'administration d\'E-Shop SN a supprimé votre produit <strong>' . e($name) . '</strong> de la plateforme.</p><p>Pour toute question, vous pouvez contacter l\'administration depuis votre espace vendeur.</p>');
        }

        return redirect()->route($this->prefix() . '.products.index')->with('success', 'Produit supprimé.');
    }

    /** Visible / masqué dans la boutique : action du VENDEUR uniquement. */
    public function toggle(Product $product)
    {
        abort_if($this->isAdmin(), 403, 'Seul le vendeur masque ou affiche son produit. Vous pouvez le bloquer.');
        $this->authorizeProduct($product);

        if ($product->is_blocked) {
            return back()->with('error', 'Ce produit est bloqué par l\'administration : vous ne pouvez pas le republier.');
        }
        $was = $product->is_purchasable;
        $product->update(['is_active' => ! $product->is_active]);
        if (! $was) {
            ProductAlerts::dispatch($product);
        }
        return back()->with('success', $product->is_active ? 'Produit visible dans la boutique.' : 'Produit masqué de la boutique.');
    }

    /** Quantité limitée (optionnelle) : stock_qty NULL = illimité ; 0 = épuisé donc en rupture. */
    private function stockFields(array $data, bool $available): array
    {
        if (! request()->boolean('limit_stock') || ($data['stock_qty'] ?? null) === null) {
            return ['stock_qty' => null];
        }
        $qty = (int) $data['stock_qty'];

        return ['stock_qty' => $qty] + ($qty === 0 ? ['is_available' => false] : []);
    }

    /** Modifier rapidement la quantité depuis la liste (champ vide = quantité illimitée). */
    public function stock(Product $product)
    {
        abort_if($this->isAdmin(), 403, 'Seul le vendeur gère le stock.');
        $this->authorizeProduct($product);
        $data = request()->validate(['stock_qty' => 'nullable|integer|min:0|max:100000']);

        $was = $product->is_purchasable;
        $qty = ($data['stock_qty'] ?? null) === null ? null : (int) $data['stock_qty'];
        $payload = ['stock_qty' => $qty];
        if ($qty === 0) {
            $payload['is_available'] = false;
        } elseif ($qty !== null && $product->stock_qty !== null && (int) $product->stock_qty <= 0) {
            $payload['is_available'] = true; // réapprovisionné : le produit redevient disponible
        }
        $product->update($payload);
        if (! $was && $product->is_purchasable) {
            ProductAlerts::dispatch($product);
        }

        return back()->with('success', $qty === null ? 'Quantité illimitée.' : ($qty === 0 ? 'Quantité à 0 : le produit est en rupture.' : "Quantité mise à jour : {$qty}."));
    }

    /** Disponible / en rupture : action du VENDEUR uniquement. */
    public function availability(Product $product)
    {
        abort_if($this->isAdmin(), 403, 'Seul le vendeur gère la disponibilité.');
        $this->authorizeProduct($product);
        if (! $product->is_available && $product->is_sold_out) {
            return back()->with('error', 'La quantité est à 0 : augmentez la quantité pour remettre ce produit en vente.');
        }
        $was = $product->is_purchasable;
        $product->update(['is_available' => ! $product->is_available]);
        if (! $was) {
            ProductAlerts::dispatch($product);
        }
        return back()->with('success', $product->is_available ? 'Produit marqué « disponible ».' : 'Produit marqué « en rupture ».');
    }

    /** Bloquer / débloquer un produit : action de l'ADMIN uniquement (modération). */
    public function block(Product $product)
    {
        abort_unless($this->isAdmin(), 403);
        $product->loadMissing('seller');

        if ($product->is_blocked) {
            $product->update(['is_blocked' => false, 'blocked_reason' => null, 'blocked_at' => null]);
            Activity::log('product.unblock', "Produit débloqué : « {$product->name} » (vendeur : {$product->seller_name})", $product);
            Notifier::notify($product->seller_id, '✅ Produit débloqué', "Votre produit « {$product->name} » a été débloqué par l'administration.", 'check-circle', 'success', null, auth()->id());
            if ($product->seller) {
                Notifier::mail($product->seller->email, $product->seller->display_name, 'Votre produit a été débloqué',
                    '<h2>Produit débloqué</h2><p>Votre produit <strong>' . e($product->name) . '</strong> a été débloqué par l\'administration.</p>'
                    . '<p>' . ($product->is_active ? 'Il est de nouveau visible dans la boutique.' : 'Il reste masqué tant que vous ne l\'avez pas republié.') . '</p>');
            }
            ProductAlerts::dispatch($product);
            return back()->with('success', 'Produit débloqué.');
        }

        $reason = trim((string) request('reason'));
        $product->update([
            'is_blocked'     => true,
            'blocked_reason' => $reason !== '' ? mb_substr($reason, 0, 255) : null,
            'blocked_at'     => now(),
        ]);

        Activity::log('product.block', "Produit bloqué : « {$product->name} » (vendeur : {$product->seller_name})" . ($reason !== '' ? " — motif : {$reason}" : ''), $product);
        Notifier::notify($product->seller_id, '⛔ Produit bloqué', "Votre produit « {$product->name} » a été bloqué par l'administration." . ($reason !== '' ? " Motif : {$reason}" : ''), 'slash-circle', 'danger', null, auth()->id());
        if ($product->seller) {
            Notifier::mail($product->seller->email, $product->seller->display_name, 'Votre produit a été bloqué',
                '<h2>Produit bloqué</h2><p>L\'administration d\'E-Shop SN a bloqué votre produit <strong>' . e($product->name) . '</strong>. Il n\'est plus visible dans la boutique.</p>'
                . ($reason !== '' ? '<p><strong>Motif :</strong> ' . e($reason) . '</p>' : '')
                . '<p>Contactez l\'administration pour en savoir plus.</p>');
        }

        return back()->with('success', 'Produit bloqué : il n\'est plus visible dans la boutique et son vendeur a été prévenu.');
    }
}
