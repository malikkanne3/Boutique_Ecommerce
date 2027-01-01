<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\Notifier;
use App\Support\Activity;
use App\Support\Portal;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AdminUserController extends Controller
{
    /** Réponse d'erreur si l'admin n'a pas le droit de gérer ce compte (lui-même, ou un admin qu'il n'a pas créé). */
    private function denied(User $target)
    {
        if ($target->canBeManagedBy(auth()->user())) {
            return null;
        }
        return back()->with('error', "Vous ne pouvez pas gérer ce compte : il s'agit de votre propre compte ou d'un administrateur que vous n'avez pas créé.");
    }

    private function loginLink(User $user): string
    {
        return $user->isClient() ? route('login') : Portal::url($user->role);
    }

    public function index()
    {
        $query = User::withCount('orders')->latest();

        if ($s = request('search')) {
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', '%' . $s . '%')
                  ->orWhere('email', 'like', '%' . $s . '%')
                  ->orWhere('shop_name', 'like', '%' . $s . '%');
            });
        }
        if ($role = request('role')) {
            if ($role === 'client') {
                $query->whereNotIn('role', ['admin', 'vendeur', 'livreur']);
            } else {
                $query->where('role', $role);
            }
        }
        if ($status = request('status')) {
            $query->where('status', $status);
        }

        $users = $query->paginate(15)->withQueryString();

        $counts = User::selectRaw('role, COUNT(*) as c')->groupBy('role')->pluck('c', 'role');
        $roleCounts = [
            'all'     => $counts->sum(),
            'client'  => $counts->get('client', 0),
            'vendeur' => $counts->get('vendeur', 0),
            'livreur' => $counts->get('livreur', 0),
            'admin'   => $counts->get('admin', 0),
        ];
        $pendingCount = User::where('status', 'pending')->count();

        return view('admin.users.index', compact('users', 'roleCounts', 'pendingCount'));
    }

    public function show(User $user)
    {
        $orders = Order::with('products')->visibleTo($user)->latest()->take(8)->get();
        $productsCount = $user->isVendeur() ? Product::where('seller_id', $user->id)->count() : null;
        $revenue = $user->isVendeur()
            ? Order::where('seller_id', $user->id)->where('status', '!=', 'cancelled')->sum('total_amount')
            : null;
        $creator = $user->created_by ? User::find($user->created_by) : null;

        return view('admin.users.show', compact('user', 'orders', 'productsCount', 'revenue', 'creator'));
    }

    public function create()
    {
        $pre = in_array(request('role'), User::ASSIGNABLE_ROLES, true) ? request('role') : 'vendeur';

        return view('admin.users.create', ['preRole' => $pre]);
    }

    public function store()
    {
        $data = request()->validate([
            'name'          => 'required|string|max:255',
            'email'         => 'required|email|unique:users,email',
            'phone'         => 'nullable|string|max:30',
            // Un admin ne crée JAMAIS de compte client : le client crée lui-même son compte (inscription).
            'role'          => 'required|in:vendeur,livreur,admin',
            'shop_name'     => 'required_if:role,vendeur|nullable|string|max:120',
            'password_mode' => 'required|in:generate,manual',
            'password'      => 'required_if:password_mode,manual|nullable|string|min:8|max:100',
        ]);

        // Mot de passe provisoire : généré, ou saisi par l'admin. L'utilisateur devra le changer à sa première connexion.
        $plain = $data['password_mode'] === 'manual' ? $data['password'] : Str::random(10);

        $user = User::create([
            'name'                 => $data['name'],
            'email'                => $data['email'],
            'phone'                => $data['phone'] ?? null,
            'role'                 => $data['role'],
            'shop_name'            => $data['role'] === 'vendeur' ? ($data['shop_name'] ?? null) : null,
            'status'               => 'active',
            'created_by'           => auth()->id(),
            'must_change_password' => true,
            'password'             => $plain,
        ]);

        $link = $this->loginLink($user);
        Notifier::mail($user->email, $user->name, '🚀 Bienvenue chez E-Shop SN — vos identifiants',
            '<h2>Bienvenue ' . e($user->name) . ' !</h2><p>Un compte <strong>' . $user->role_label . '</strong> a été créé pour vous.</p>'
            . \App\Support\MailTemplate::note('<b>E-mail :</b> ' . e($user->email) . '<br><b>Mot de passe provisoire :</b> <span style="font-family:\'Courier New\',monospace;font-size:17px;font-weight:800;letter-spacing:1px">' . e($plain) . '</span>', 'info')
            . '<p style="text-align:center;margin:22px 0"><a href="' . e($link) . '" style="background:#7c3aed;color:#fff;padding:12px 24px;border-radius:10px;text-decoration:none;font-weight:bold">Me connecter</a></p>'
            . '<p style="font-size:13px;color:#666">Vous devrez choisir votre propre mot de passe dès la première connexion. Gardez ce lien de connexion pour vous.</p>');

        Activity::log('user.create', "Compte {$user->role} créé : {$user->name} ({$user->email})", $user);

        return redirect()->route('admin.users.index')
            ->with('success', "Compte {$user->role_label} créé pour {$user->name}.")
            ->with('generated_password', ['email' => $user->email, 'password' => $plain, 'link' => $link]);
    }

    /** Changement de rôle : livreurs, vendeurs, et admins créés par l'admin connecté (jamais les clients). */
    public function changeRole(User $user)
    {
        $admin = auth()->user();

        if (! $user->canChangeRoleBy($admin)) {
            return back()->with('error', $user->isClient()
                ? 'Le rôle d\'un client ne peut pas être modifié : un client gère son propre compte.'
                : 'Vous ne pouvez changer que le rôle des livreurs, des vendeurs et des administrateurs que vous avez créés.');
        }

        $data = request()->validate([
            'role'      => 'required|in:' . implode(',', User::ASSIGNABLE_ROLES),
            'shop_name' => 'nullable|string|max:120',
        ]);

        $newRole = $data['role'];
        $oldRole = $user->role;

        if ($newRole === $oldRole) {
            return back()->with('error', "{$user->name} a déjà ce rôle.");
        }
        if (! in_array($user->account_status, ['active', 'suspended'], true)) {
            return back()->with('error', 'Validez ou refusez d\'abord la demande de ce compte avant de changer son rôle.');
        }
        if ($newRole === 'vendeur' && ! $user->shop_name && empty(trim((string) ($data['shop_name'] ?? '')))) {
            return back()->with('error', 'Indiquez le nom de la boutique pour passer ce compte en vendeur.');
        }

        // On ne coupe pas un travail en cours : commandes d'un vendeur ou livraisons d'un livreur
        if ($oldRole === 'vendeur' && Order::where('seller_id', $user->id)->whereIn('status', ['pending', 'confirmed', 'assigned', 'delivering', 'problem'])->exists()) {
            return back()->with('error', "{$user->name} a encore des commandes en cours. Attendez qu'elles soient livrées ou annulées avant de changer son rôle.");
        }
        if ($oldRole === 'livreur' && Order::where('livreur_id', $user->id)->whereIn('status', ['assigned', 'delivering', 'problem'])->exists()) {
            return back()->with('error', "{$user->name} a encore des livraisons en cours. Attendez qu'elles soient terminées avant de changer son rôle.");
        }

        DB::transaction(function () use ($user, $admin, $newRole, $oldRole, $data) {
            $update = ['role' => $newRole];

            if ($newRole === 'vendeur' && ! $user->shop_name) {
                $update['shop_name'] = trim($data['shop_name']);
            }
            if ($newRole === 'admin') {
                $update['created_by'] = $admin->id; // l'admin qui nomme un administrateur peut ensuite gérer son rôle
            }
            $user->update($update);

            // Un ancien vendeur n'a plus de boutique : ses produits sont masqués (conservés pour l'historique des commandes)
            if ($oldRole === 'vendeur') {
                Product::where('seller_id', $user->id)->update(['is_active' => false]);
            }
        });

        $user->refresh();
        Activity::log('user.role', "Rôle de {$user->name} ({$user->email}) : {$oldRole} → {$user->role}", $user);
        $link = $this->loginLink($user);

        Notifier::notify($user->id, '🔄 Votre rôle a changé', "Votre compte est maintenant : {$user->role_label}.", 'person-badge', 'primary', null, $admin->id);
        Notifier::mail($user->email, $user->name, '🔄 Votre rôle sur E-Shop SN a changé',
            '<h2>Bonjour ' . e($user->name) . '</h2><p>Un administrateur a modifié votre rôle : vous êtes désormais <strong>' . e($user->role_label) . '</strong>.</p>'
            . '<p style="text-align:center;margin:22px 0"><a href="' . e($link) . '" style="background:#7c3aed;color:#fff;padding:12px 24px;border-radius:10px;text-decoration:none;font-weight:bold">Accéder à mon espace</a></p>'
            . '<p style="font-size:13px;color:#666">Gardez ce lien de connexion pour vous. Vos identifiants (e-mail et mot de passe) ne changent pas.</p>');

        return back()->with('success', "{$user->name} est maintenant {$user->role_label}." . ($oldRole === 'vendeur' ? ' Ses produits ont été masqués.' : ''));
    }

    /** Accorde ou retire le badge « vendeur vérifié » (après contrôle par l'administration). */
    public function verify(User $user)
    {
        if (! $user->isVendeur() || $user->status !== 'active') {
            return back()->with('error', 'Seul un vendeur actif peut recevoir le badge « vérifié ».');
        }
        $on = ! $user->is_verified;
        $user->update(['is_verified' => $on, 'verified_at' => $on ? now() : null]);
        Activity::log('user.verify', ($on ? 'Badge « vérifié » accordé à ' : 'Badge « vérifié » retiré à ') . "{$user->name} ({$user->shop_name})", $user);

        if ($on) {
            Notifier::notify($user->id, '✅ Boutique vérifiée', 'Félicitations ! Votre boutique porte désormais le badge « vendeur vérifié ». Vos clients vous feront plus confiance.', 'patch-check', 'success', null, auth()->id());
        }

        return back()->with('success', $on ? "{$user->display_name} est maintenant « vendeur vérifié »." : 'Badge « vérifié » retiré.');
    }

    public function approve(User $user)
    {
        if ($user->status !== 'pending') {
            return back()->with('error', 'Ce compte n\'est pas en attente de validation.');
        }

        // Livreur proposé par un vendeur : validation, mot de passe provisoire et lien de connexion
        if ($user->role === 'livreur') {
            $plain = Str::random(10);
            $user->update(['status' => 'active', 'password' => $plain, 'must_change_password' => true]);
            Activity::log('user.approve', "Livreur validé : {$user->name} ({$user->email})", $user);

            $link = Portal::url('livreur');
            Notifier::mail($user->email, $user->name, '✅ Votre compte livreur est validé — vos identifiants',
                '<h2>Bienvenue ' . e($user->name) . ' !</h2><p>Votre compte <strong>livreur</strong> E-Shop SN a été validé par l\'administration. Vous pouvez recevoir des missions de <strong>toutes les boutiques</strong> de la plateforme.</p>'
                . \App\Support\MailTemplate::note('<b>E-mail :</b> ' . e($user->email) . '<br><b>Mot de passe provisoire :</b> <span style="font-family:\'Courier New\',monospace;font-size:17px;font-weight:800;letter-spacing:1px">' . e($plain) . '</span>', 'info')
                . \App\Support\MailTemplate::button($link, 'Me connecter', '#ea580c')
                . '<p style="font-size:13px;color:#666">Vous choisirez votre propre mot de passe dès la première connexion. Gardez ce lien pour vous.</p>');

            if ($user->created_by) {
                Notifier::notify($user->created_by, '✅ Livreur validé', "{$user->name} est validé : vous pouvez lui assigner des commandes.", 'check-circle', 'success', Portal::path('vendeur', 'livreurs'), auth()->id());
            }

            return back()->with('success', "Le livreur {$user->name} est validé. Ses identifiants lui ont été envoyés par e-mail.");
        }

        $user->update(['status' => 'active']);
        Activity::log('user.approve', "Boutique validée : {$user->name} ({$user->email})", $user);

        Notifier::mail($user->email, $user->name, '✅ Votre boutique est validée',
            '<h2>Félicitations ' . e($user->name) . ' !</h2><p>Votre boutique <strong>' . e($user->shop_name) . '</strong> a été validée. Vous pouvez dès maintenant vous connecter et publier vos produits.</p>'
            . '<p style="text-align:center;margin:22px 0"><a href="' . e($this->loginLink($user)) . '" style="background:#059669;color:#fff;padding:12px 24px;border-radius:10px;text-decoration:none;font-weight:bold">Accéder à mon espace vendeur</a></p>'
            . '<p style="font-size:13px;color:#666">Conservez précieusement ce lien : c\'est votre page de connexion personnelle.</p>');

        return back()->with('success', "La boutique de {$user->name} est validée. Un e-mail avec son lien de connexion lui a été envoyé.");
    }

    public function reject(User $user)
    {
        if ($user->status !== 'pending') {
            return back()->with('error', 'Ce compte n\'est pas en attente de validation.');
        }
        $user->update(['status' => 'rejected']);
        Activity::log('user.reject', "Demande refusée : {$user->name} ({$user->email})", $user);

        if ($user->role === 'livreur') {
            if ($user->created_by) {
                Notifier::notify($user->created_by, '❌ Livreur refusé', "La demande pour le livreur {$user->name} n'a pas été acceptée.", 'x-circle', 'danger', Portal::path('vendeur', 'livreurs'), auth()->id());
            }
            return back()->with('success', 'Demande refusée. Le vendeur en est informé.');
        }

        Notifier::mail($user->email, $user->name, 'Votre demande de boutique',
            '<h2>Bonjour ' . e($user->name) . '</h2><p>Après examen, votre demande d\'ouverture de boutique n\'a malheureusement pas pu être acceptée pour le moment.</p><p>Vous pouvez contacter l\'administration pour plus d\'informations.</p>');

        return back()->with('success', 'Demande refusée.');
    }

    public function toggleStatus(User $user)
    {
        if ($r = $this->denied($user)) {
            return $r;
        }
        if (! in_array($user->account_status, ['active', 'suspended'], true)) {
            return back()->with('error', 'Utilisez « Valider » ou « Refuser » pour une demande en attente.');
        }

        $suspend = $user->account_status === 'active';
        $user->update(['status' => $suspend ? 'suspended' : 'active']);
        Activity::log($suspend ? 'user.suspend' : 'user.activate', ($suspend ? 'Compte suspendu' : 'Compte réactivé') . " : {$user->name} ({$user->email})", $user);

        return back()->with('success', $suspend
            ? "Le compte de {$user->name} est désactivé. Il est déconnecté immédiatement."
            : "Le compte de {$user->name} est réactivé.");
    }

    public function resetPassword(User $user)
    {
        if ($r = $this->denied($user)) {
            return $r;
        }

        $plain = Str::random(10);
        $user->update(['password' => $plain, 'must_change_password' => true]);
        Activity::log('user.reset_password', "Mot de passe réinitialisé : {$user->name} ({$user->email})", $user);

        Notifier::mail($user->email, $user->name, '🔑 Votre mot de passe a été réinitialisé',
            '<h2>Mot de passe réinitialisé</h2><p>Un administrateur a réinitialisé votre mot de passe.</p></p>'
            . \App\Support\MailTemplate::note('<b>Mot de passe provisoire :</b> <span style="font-family:\'Courier New\',monospace;font-size:17px;font-weight:800;letter-spacing:1px">' . e($plain) . '</span>', 'info')
            . '<p style="text-align:center;margin:22px 0"><a href="' . e($this->loginLink($user)) . '" style="background:#7c3aed;color:#fff;padding:12px 24px;border-radius:10px;text-decoration:none;font-weight:bold">Me connecter</a></p>'
            . '<p style="font-size:13px;color:#666">Vous devrez en choisir un nouveau dès la connexion.</p>');

        return back()->with('success', "Mot de passe de {$user->name} réinitialisé.")
            ->with('generated_password', ['email' => $user->email, 'password' => $plain, 'link' => $this->loginLink($user)]);
    }

    public function destroy(User $user)
    {
        if ($r = $this->denied($user)) {
            return $r;
        }
        Activity::log('user.delete', "Compte supprimé : {$user->name} ({$user->email}) — {$user->role_label}", $user);
        $user->delete();
        return redirect()->route('admin.users.index')->with('success', 'Compte supprimé. Son adresse e-mail est de nouveau disponible.');
    }
}
