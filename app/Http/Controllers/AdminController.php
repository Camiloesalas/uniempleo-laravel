<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Egresado;
use App\Models\Empresa;
use App\Models\Estudiante;
use App\Models\Postulacion;
use App\Models\Usuario;
use App\Models\Vacante;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller
{
    public function overview(): JsonResponse
    {
        $vacStats = Vacante::selectRaw('COUNT(*) as total, COALESCE(SUM(CASE WHEN activa THEN 1 ELSE 0 END), 0) as activas')
            ->first();

        $stats = [
            'usuarios' => Usuario::where('tipo', '!=', 'admin')->count(),
            'estudiantes' => Estudiante::count(),
            'egresados' => Egresado::count(),
            'empresas' => Empresa::count(),
            'vacantes_activas' => (int) ($vacStats->activas ?? 0),
            'vacantes_totales' => (int) ($vacStats->total ?? 0),
            'postulaciones' => Postulacion::count(),
        ];

        $usuarios = Usuario::with(['estudiante', 'egresado', 'empresa'])
            ->where('tipo', '!=', 'admin')
            ->orderByDesc('id')
            ->limit(200)
            ->get()
            ->map(function (Usuario $u): array {
                $nombre = trim("{$u->nombres} {$u->apellidos}");
                $documento = '';
                $detalle = '';

                if ($u->tipo === 'estudiante' && $u->estudiante !== null) {
                    $nombre = trim("{$u->estudiante->nombres} {$u->estudiante->apellidos}") ?: $nombre;
                    $documento = $u->estudiante->codigo ?: $u->estudiante->cedula;
                    $detalle = $u->estudiante->programa ?: 'Estudiante';
                } elseif ($u->tipo === 'egresado' && $u->egresado !== null) {
                    $nombre = trim("{$u->egresado->nombres} {$u->egresado->apellidos}") ?: $nombre;
                    $documento = $u->egresado->cedula;
                    $detalle = $u->egresado->programa ?: 'Egresado';
                } elseif ($u->tipo === 'empresa' && $u->empresa !== null) {
                    $nombre = $u->empresa->razon ?: $nombre;
                    $documento = $u->empresa->nit;
                    $detalle = $u->empresa->sector ?: 'Empresa';
                }

                return [
                    'id' => $u->id,
                    'tipo' => $u->tipo,
                    'email' => $u->email,
                    'nombre' => $nombre ?: explode('@', $u->email)[0],
                    'documento' => $documento,
                    'detalle' => $detalle,
                    'activo' => (bool) $u->activo,
                ];
            })
            ->values();

        $vacantes = Vacante::with('empresa')
            ->withCount('postulaciones')
            ->orderByDesc('fecha_pub')
            ->limit(200)
            ->get()
            ->map(fn (Vacante $v): array => [
                'id' => $v->id,
                'titulo' => $v->titulo,
                'empresa' => $v->empresa?->razon ?? 'Empresa',
                'ciudad' => $v->ciudad ?? '—',
                'modalidad' => $v->modalidad ?? '—',
                'activa' => (bool) $v->activa,
                'estado' => $v->estado ?? ($v->activa ? 'activa' : 'pausada'),
                'postulaciones_count' => $v->postulaciones_count ?? 0,
                'vista_count' => $v->vista_count ?? 0,
                'fecha_publicacion' => $v->fecha_pub?->format('Y-m-d H:i:s'),
            ])
            ->values();

        /** @var Usuario|null $admin */
        $admin = Auth::user();

        return response()->json([
            'ok' => true,
            'admin' => [
                'email' => $admin?->email ?? '',
                'nombre' => trim(($admin?->nombres ?? 'Administrador').' '.($admin?->apellidos ?? '')),
            ],
            'stats' => $stats,
            'usuarios' => $usuarios,
            'vacantes' => $vacantes,
        ]);
    }

    public function toggleUserStatus(Request $request): JsonResponse
    {
        /** @var Usuario|null $admin */
        $admin = Auth::user();
        $userId = (int) $request->input('id', 0);

        if ($userId <= 0) {
            return response()->json(['ok' => false, 'msg' => 'ID de usuario inválido'], 400);
        }

        $target = Usuario::find($userId);
        if ($target === null) {
            return response()->json(['ok' => false, 'msg' => 'Usuario no encontrado'], 404);
        }

        if ($target->tipo === 'admin' || ($admin !== null && $target->id === $admin->id)) {
            return response()->json(['ok' => false, 'msg' => 'No puedes desactivar una cuenta de administrador'], 422);
        }

        $target->activo = ! $target->activo;
        $target->save();

        if (! $target->activo && config('session.driver') === 'database') {
            DB::table((string) config('session.table', 'sessions'))
                ->where('user_id', $target->id)
                ->delete();
        }

        return response()->json([
            'ok' => true,
            'id' => $target->id,
            'activo' => (bool) $target->activo,
        ]);
    }

    public function toggleVacanteStatus(Request $request): JsonResponse
    {
        $vacanteId = (int) $request->input('id', 0);
        if ($vacanteId <= 0) {
            return response()->json(['ok' => false, 'msg' => 'ID de vacante inválido'], 400);
        }

        $vacante = Vacante::find($vacanteId);
        if ($vacante === null) {
            return response()->json(['ok' => false, 'msg' => 'Vacante no encontrada'], 404);
        }

        $vacante->activa = ! $vacante->activa;
        $vacante->estado = $vacante->activa ? 'activa' : 'pausada';
        $vacante->save();

        $this->invalidatePublicCaches();

        return response()->json([
            'ok' => true,
            'id' => $vacante->id,
            'activa' => (bool) $vacante->activa,
            'estado' => $vacante->estado,
        ]);
    }

    public function deleteVacante(Request $request): JsonResponse
    {
        $vacanteId = (int) $request->input('id', 0);
        if ($vacanteId <= 0) {
            return response()->json(['ok' => false, 'msg' => 'ID de vacante inválido'], 400);
        }

        $vacante = Vacante::find($vacanteId);
        if ($vacante === null) {
            return response()->json(['ok' => false, 'msg' => 'Vacante no encontrada'], 404);
        }

        $vacante->delete();
        $this->invalidatePublicCaches();

        return response()->json(['ok' => true]);
    }

    private function invalidatePublicCaches(): void
    {
        Cache::forget('uniempleo:public-vacantes');
        Cache::forget('uniempleo:global-stats');
        Cache::forget('uniempleo:empresas-aliadas');
    }
}

