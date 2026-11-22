<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Alerta;
use App\Models\Usuario;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class AlertaController extends Controller
{
    public function index(): JsonResponse
    {
        /** @var Usuario|null $user */
        $user = Auth::user();

        if ($user === null) {
            return response()->json([
                'ok' => false,
                'msg' => 'No autenticado',
            ], 401);
        }

        $alerts = Alerta::where('usuario_id', $user->id)
            ->orderByDesc('created_at')
            ->limit(25)
            ->get()
            ->map(fn (Alerta $a): array => [
                'id' => $a->id,
                'tipo' => $a->tipo,
                'mensaje' => $a->mensaje,
                'created_at' => $a->created_at?->format('Y-m-d H:i:s'),
            ]);

        return response()->json([
            'ok' => true,
            'count' => $alerts->count(),
            'alerts' => $alerts,
        ]);
    }

    public function clear(): JsonResponse
    {
        /** @var Usuario|null $user */
        $user = Auth::user();

        if ($user === null) {
            return response()->json([
                'ok' => false,
                'msg' => 'No autenticado',
            ], 401);
        }

        $deleted = Alerta::where('usuario_id', $user->id)->delete();

        return response()->json([
            'ok' => true,
            'deleted' => $deleted,
        ]);
    }
}
