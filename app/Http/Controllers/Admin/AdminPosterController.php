<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Poster;
use App\Support\Activity;
use App\Support\ImageOptimizer;
use Illuminate\Support\Facades\Storage;

/** Affiches promotionnelles de la page d'accueil (Noël, Pâques, Tabaski, soldes…). */
class AdminPosterController extends Controller
{
    private function rules(): array
    {
        return [
            'title'        => 'required|string|max:120',
            'subtitle'     => 'nullable|string|max:255',
            'badge'        => 'nullable|string|max:40',
            'theme'        => 'required|in:' . implode(',', array_keys(Poster::THEMES)),
            'link_url'     => 'nullable|string|max:500',
            'cta_label'    => 'nullable|string|max:40',
            'starts_at'    => 'nullable|date',
            'ends_at'      => 'nullable|date|after_or_equal:starts_at',
            'sort'         => 'nullable|integer|min:0|max:9999',
            'image'        => 'nullable|image|max:10240',
            'coupon_code'  => 'nullable|string|max:40|exists:coupons,code',
        ];
    }

    public function index()
    {
        return view('admin.posters.index', ['posters' => Poster::orderBy('sort')->orderByDesc('id')->get()]);
    }

    public function create()
    {
        return view('admin.posters.create', ['poster' => new Poster(['theme' => 'custom', 'is_active' => true])]);
    }

    public function store()
    {
        $data = request()->validate($this->rules());
        $data['is_active'] = request()->boolean('is_active');
        $data['show_countdown'] = request()->boolean('show_countdown');
        $data['coupon_code'] = filled($data['coupon_code'] ?? null) ? \App\Models\Coupon::normalize($data['coupon_code']) : null;
        $data['sort']      = $data['sort'] ?? ((int) Poster::max('sort') + 1);
        if (request()->hasFile('image')) {
            $data['image'] = ImageOptimizer::store(request()->file('image'), 'posters', 'banner');
        }
        unset($data['remove_image']);
        $poster = Poster::create($data);
        Activity::log('poster.create', "Affiche créée : {$poster->title}", $poster);

        return redirect()->route('admin.posters.index')->with('success', 'Affiche créée : elle s\'affiche sur la page d\'accueil pendant sa période.');
    }

    public function edit(Poster $poster)
    {
        return view('admin.posters.edit', compact('poster'));
    }

    public function update(Poster $poster)
    {
        $data = request()->validate($this->rules());
        $data['is_active'] = request()->boolean('is_active');
        $data['show_countdown'] = request()->boolean('show_countdown');
        $data['coupon_code'] = filled($data['coupon_code'] ?? null) ? \App\Models\Coupon::normalize($data['coupon_code']) : null;
        $data['sort']      = $data['sort'] ?? $poster->sort;
        if (request()->hasFile('image')) {
            if ($poster->image) {
                Storage::disk('public')->delete($poster->image);
            }
            $data['image'] = ImageOptimizer::store(request()->file('image'), 'posters', 'banner');
        } elseif (request()->boolean('remove_image') && $poster->image) {
            Storage::disk('public')->delete($poster->image);
            $data['image'] = null;
        }
        $poster->update($data);
        Activity::log('poster.update', "Affiche modifiée : {$poster->title}", $poster);

        return redirect()->route('admin.posters.index')->with('success', 'Affiche mise à jour.');
    }

    public function toggle(Poster $poster)
    {
        $poster->update(['is_active' => ! $poster->is_active]);

        return back()->with('success', $poster->is_active ? 'Affiche activée.' : 'Affiche masquée.');
    }

    public function destroy(Poster $poster)
    {
        if ($poster->image) {
            Storage::disk('public')->delete($poster->image);
        }
        Activity::log('poster.delete', "Affiche supprimée : {$poster->title}", $poster);
        $poster->delete();

        return redirect()->route('admin.posters.index')->with('success', 'Affiche supprimée.');
    }
}
