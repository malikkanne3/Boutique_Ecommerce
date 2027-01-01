<?php
namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Portal;
use App\Support\TwoFactor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;

/** Deuxième étape de la connexion administrateur / vendeur : code reçu par e-mail. */
class TwoFactorController extends Controller
{
    private function pending(Request $request): ?User
    {
        $id = $request->session()->get('2fa.user_id');
        $user = $id ? User::find($id) : null;

        return ($user && in_array($user->role, ['admin', 'vendeur'], true) && ($user->status ?? 'active') === 'active') ? $user : null;
    }

    private function restart(Request $request, string $message): RedirectResponse
    {
        $role = 'admin';
        if ($id = $request->session()->get('2fa.user_id')) {
            TwoFactor::forget((int) $id);
            $role = User::whereKey($id)->value('role') ?: 'admin';
        }
        $request->session()->forget(['2fa.user_id', '2fa.remember']);

        return redirect(Portal::url($role === 'vendeur' ? 'vendeur' : 'admin'))->withErrors(['email' => $message]);
    }

    public function show(Request $request)
    {
        $user = $this->pending($request);
        if (! $user) {
            return redirect()->route('login');
        }

        return view('auth.two-factor', ['maskedEmail' => TwoFactor::mask($user->email)]);
    }

    public function verify(Request $request): RedirectResponse
    {
        $user = $this->pending($request);
        if (! $user) {
            return redirect()->route('login');
        }
        $request->validate(['code' => 'required|string|min:6|max:10']);

        $limiter = '2fa-verify:' . $user->id . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($limiter, 10)) {
            return $this->restart($request, 'Trop de tentatives. Reconnectez-vous dans quelques minutes.');
        }

        $result = TwoFactor::check($user, (string) $request->input('code'));
        if ($result === 'bad') {
            RateLimiter::hit($limiter, 600);
            return back()->withErrors(['code' => 'Code incorrect. Vérifiez le dernier e-mail reçu.']);
        }
        if ($result === 'expired') {
            return back()->withErrors(['code' => 'Ce code a expiré. Demandez-en un nouveau.']);
        }
        if ($result === 'locked') {
            return $this->restart($request, 'Trop de codes incorrects. Reconnectez-vous pour recevoir un nouveau code.');
        }

        RateLimiter::clear($limiter);
        $remember = (bool) $request->session()->get('2fa.remember', false);
        $request->session()->forget(['2fa.user_id', '2fa.remember']);

        Auth::guard('web')->login($user, $remember);
        $request->session()->regenerate();

        $request->session()->put('pwa_offer', true);

        return redirect()->intended($user->dashboardUrl());
    }

    public function resend(Request $request): RedirectResponse
    {
        $user = $this->pending($request);
        if (! $user) {
            return redirect()->route('login');
        }

        $limiter = '2fa-resend:' . $user->id;
        if (RateLimiter::tooManyAttempts($limiter, 1)) {
            return back()->withErrors(['code' => 'Patientez ' . RateLimiter::availableIn($limiter) . ' s avant de redemander un code.']);
        }
        RateLimiter::hit($limiter, 60);

        return TwoFactor::send($user)
            ? back()->with('status', 'Un nouveau code vient d\'être envoyé.')
            : back()->withErrors(['code' => 'L\'e-mail n\'a pas pu être envoyé. Vérifiez la configuration des e-mails du serveur.']);
    }

    public function cancel(Request $request): RedirectResponse
    {
        $role = 'admin';
        if ($id = $request->session()->get('2fa.user_id')) {
            TwoFactor::forget((int) $id);
            $role = User::whereKey($id)->value('role') ?: 'admin';
        }
        $request->session()->forget(['2fa.user_id', '2fa.remember']);

        return redirect(Portal::url($role === 'vendeur' ? 'vendeur' : 'admin'));
    }
}
