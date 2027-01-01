<?php
namespace App\Http\Controllers\Vendeur;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Notifier;
use App\Support\Activity;
use App\Support\ImageOptimizer;
use App\Support\Portal;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Un vendeur peut proposer un livreur. Le compte est créé « en attente » : l'administrateur doit le valider.
 * Une fois validé, le livreur est COMMUN à toute la plateforme : n'importe quel vendeur peut lui assigner une commande.
 */
class VendeurLivreurController extends Controller
{
    public function index()
    {
        $me = auth()->user();

        // Mes propositions (tous statuts) puis les autres livreurs actifs de la plateforme
        $mine = User::where('role', 'livreur')->where('created_by', $me->id)->latest()->get();
        $others = User::where('role', 'livreur')->where('status', 'active')
            ->where(fn ($q) => $q->whereNull('created_by')->orWhere('created_by', '!=', $me->id))
            ->withCount(['deliveries as active_count' => fn ($q) => $q->whereIn('status', ['assigned', 'delivering'])])
            ->orderBy('name')->get();

        return view('vendeur.livreurs.index', compact('mine', 'others'));
    }

    public function create()
    {
        return view('vendeur.livreurs.create');
    }

    public function store()
    {
        $data = request()->validate([
            'name'  => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'phone' => 'required|string|max:30',
            'photo' => 'nullable|image|max:12288',
        ], [
            'email.unique'   => 'Cette adresse e-mail est déjà utilisée par un autre compte.',
            'phone.required' => 'Le numéro de téléphone du livreur est obligatoire.',
        ]);

        $me = auth()->user();
        $livreur = User::create([
            'name'                 => $data['name'],
            'email'                => $data['email'],
            'phone'                => $data['phone'],
            'role'                 => 'livreur',
            'status'               => 'pending',          // doit être validé par l'administrateur
            'created_by'           => $me->id,
            'must_change_password' => true,
            'password'             => Str::random(32),    // le mot de passe provisoire est généré à la validation
            'avatar'               => request()->hasFile('photo') ? ImageOptimizer::store(request()->file('photo'), 'avatars', 'avatar') : null,
        ]);

        Activity::log('livreur.propose', "Livreur proposé par {$me->display_name} : {$livreur->name} ({$livreur->email})", $livreur);

        foreach (User::where('role', 'admin')->where('status', 'active')->get() as $admin) {
            Notifier::notify($admin->id, '🚴 Nouveau livreur à valider', "{$me->display_name} propose le livreur {$livreur->name}.", 'person-plus', 'warning', Portal::path('admin', 'users/' . $livreur->id), $me->id);
        }
        $admins = User::where('role', 'admin')->where('status', 'active')->pluck('email')->all();
        foreach ($admins as $adminEmail) {
            Notifier::mail($adminEmail, 'Administrateur', '🚴 Nouveau livreur à valider : ' . $livreur->name,
                '<h2>Un livreur est à valider</h2><p>La boutique <strong>' . e($me->display_name) . '</strong> propose le livreur <strong>' . e($livreur->name) . '</strong> (' . e($livreur->email) . ', ' . e($livreur->phone) . ').</p>'
                . '<p>Une fois validé, ce livreur sera disponible pour <strong>tous les vendeurs</strong> de la plateforme.</p>'
                . \App\Support\MailTemplate::button(url(Portal::path('admin', 'users/' . $livreur->id)), 'Examiner la demande'));
        }

        return redirect()->route('vendeur.livreurs.index')
            ->with('success', "Demande envoyée : {$livreur->name} pourra livrer dès que l'administration aura validé son compte.");
    }

    /** Retirer une demande encore en attente. */
    public function destroy(User $livreur)
    {
        abort_unless($livreur->role === 'livreur' && (int) $livreur->created_by === (int) auth()->id() && $livreur->status === 'pending', 403);
        if ($livreur->avatar) {
            Storage::disk('public')->delete($livreur->avatar);
        }
        $livreur->delete();

        return back()->with('success', 'Demande retirée.');
    }
}
