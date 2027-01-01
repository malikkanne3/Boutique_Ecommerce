<?php
namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Support\Portal;
use App\Support\TwoFactor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();
        $request->session()->regenerate();

        $user     = auth()->user();
        $portal   = $request->input('portal');
        $expected = in_array($portal, ['admin', 'vendeur', 'livreur'], true) ? $portal : 'client';

        // Chaque page de connexion n'accepte que les comptes de son propre espace
        $roleOk = $expected === 'client' ? $user->isClient() : $user->role === $expected;
        if (! $roleOk) {
            $this->forget($request);
            return redirect($expected === 'client' ? route('login') : Portal::url($expected))
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Ces identifiants ne correspondent à aucun compte de cet espace.']);
        }

        // Compte pas encore validé / désactivé / refusé
        $status = $user->status ?? 'active';
        if ($status !== 'active') {
            $messages = [
                'pending'   => $user->role === 'livreur'
                    ? 'Votre compte livreur est en cours de validation par l\'administration. Vous recevrez un e-mail avec vos identifiants dès qu\'il sera validé.'
                    : 'Votre demande de compte vendeur est en cours de validation par l\'administration. Vous recevrez un e-mail dès qu\'elle sera traitée.',
                'rejected'  => 'Votre demande de compte a été refusée.',
                'suspended' => 'Ce compte a été désactivé. Contactez l\'administration.',
            ];
            $this->forget($request);
            return redirect($expected === 'client' ? route('login') : Portal::url($expected))
                ->withInput($request->only('email'))
                ->withErrors(['email' => $messages[$status] ?? $messages['suspended']]);
        }

        // Administrateur et vendeur : seconde étape obligatoire (code envoyé par e-mail) avant d'ouvrir la session
        if (TwoFactor::required($user)) {
            $remember = $request->boolean('remember') && $user->role !== 'admin';
            Auth::guard('web')->logout();
            $request->session()->put(['2fa.user_id' => $user->id, '2fa.remember' => $remember]);

            if (! TwoFactor::send($user)) {
                $request->session()->forget(['2fa.user_id', '2fa.remember']);
                return redirect(Portal::url($user->role))
                    ->withInput($request->only('email'))
                    ->withErrors(['email' => 'Le code de vérification n\'a pas pu être envoyé par e-mail. Vérifiez la configuration des e-mails du serveur.']);
            }

            return redirect()->route('two-factor.show');
        }

        $request->session()->put('pwa_offer', true);   // propose d'installer l'application juste après la connexion

        return redirect()->intended($user->dashboardUrl());
    }

    public function destroy(Request $request): RedirectResponse
    {
        $role = $request->user() ? $request->user()->role : null;
        $this->forget($request);

        return redirect(in_array($role, ['admin', 'vendeur', 'livreur'], true) ? Portal::url($role) : '/');
    }

    private function forget(Request $request): void
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }
}
