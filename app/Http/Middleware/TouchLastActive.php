<?php
namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;

/**
 * Note la dernière activité de l'utilisateur connecté (au plus une écriture par minute et par session).
 * Sert à ne pas envoyer de notification push à quelqu'un qui consulte déjà l'application.
 */
class TouchLastActive
{
    public function handle(Request $request, Closure $next)
    {
        try {
            $user = $request->user();
            if ($user && ! $request->is('push/*')) {
                $last = (int) $request->session()->get('last_active_touch', 0);
                if (now()->timestamp - $last >= 60) {
                    User::whereKey($user->id)->update(['last_active_at' => now()]);
                    $request->session()->put('last_active_touch', now()->timestamp);
                }
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return $next($request);
    }
}
