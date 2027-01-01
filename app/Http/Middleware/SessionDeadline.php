<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;

/** Durée maximale d'une connexion, par rôle : au-delà, il faut retaper le mot de passe. */
class SessionDeadline
{
    /** Minutes [sans « Rester connecté », avec]. */
    public const LIMITS = [
        'client'  => [7 * 1440, 14 * 1440],
        'livreur' => [7 * 1440, 14 * 1440],
        'vendeur' => [1440, 5 * 1440],
        'admin'   => [1440, 1440],
    ];

    public static function start($user, bool $remember): void
    {
        $minutes = (self::LIMITS[$user->role] ?? self::LIMITS['client'])[$remember && $user->role !== 'admin' ? 1 : 0];
        Cookie::queue('eshop_until', $user->id . '|' . now()->addMinutes($minutes)->timestamp, 30 * 1440);
    }

    public function handle(Request $request, Closure $next)
    {
        $user = Auth::user();
        if ($user) {
            [$id, $until] = array_pad(explode('|', (string) $request->cookie('eshop_until')), 2, 0);
            if ((int) $id !== (int) $user->id || (int) $until < time()) {
                $role = $user->role;
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                if ($request->expectsJson()) {
                    return response()->json(['message' => 'Session expirée.'], 401);
                }
                $slug = config('portals.' . $role);

                return redirect($slug ? url('/' . $slug) : route('login'))->with('status', 'Pour votre sécurité, veuillez retaper votre mot de passe.');
            }
        }

        return $next($request);
    }
}
