<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\Usuario;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        /** @var Usuario|null $user */
        $user = $request->user();

        if ($user === null) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'ok' => false,
                    'msg' => 'No autenticado.',
                ], 401);
            }

            return redirect()->route('login');
        }

        if (! $user->activo) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'ok' => false,
                    'msg' => 'Tu cuenta se encuentra desactivada.',
                ], 403);
            }

            return redirect()->route('login');
        }

        if (! in_array($user->tipo, $roles, true)) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'ok' => false,
                    'msg' => 'No tienes permiso para acceder a este recurso.',
                ], 403);
            }

            abort(403, 'No tienes permiso para acceder a este panel.');
        }

        return $next($request);
    }
}
