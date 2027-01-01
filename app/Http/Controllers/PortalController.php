<?php
namespace App\Http\Controllers;

use App\Models\User;
use App\Support\AuthTheme;

/** Page de connexion dédiée à chaque rôle, accessible uniquement par son lien secret. */
class PortalController extends Controller
{
    public function show(string $role)
    {
        abort_unless(in_array($role, AuthTheme::PRO, true), 404);

        // Déjà connecté : direction son propre tableau de bord
        if (auth()->check()) {
            return redirect(auth()->user()->dashboardUrl());
        }

        return view('auth.portal', [
            'role'  => $role,
            'meta'  => AuthTheme::meta($role),
            'label' => User::ROLES[$role],
        ]);
    }
}
