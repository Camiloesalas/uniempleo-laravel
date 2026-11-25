<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Alerta;
use App\Models\Empresa;
use App\Models\Usuario;
use App\Models\Vacante;
use App\Models\VistaEmpresa;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class VacanteController extends Controller
{
    public function publicIndex(): JsonResponse
    {
        $vacantes = Cache::remember('uniempleo:public-vacantes', 45, static function (): array {
            return Vacante::with(['empresa'])
                ->where('activa', true)
                ->orderByDesc('fecha_pub')
                ->limit(100)
                ->get()
                ->map(function (Vacante $v): array {
                    $empresa = $v->empresa;

                    return [
                        'id' => $v->id,
                        'empresa_id' => $v->empresa_id,
                        'titulo' => $v->titulo,
                        'descripcion' => $v->descripcion,
                        'area' => $v->area,
                        'requisitos' => $v->requisitos,
                        'ciudad' => $v->ciudad,
                        'tipo' => $v->tipo,
                        'jornada' => $v->jornada,
                        'educacion' => $v->educacion,
                        'modalidad' => $v->modalidad,
                        'salario' => $v->salario,
                        'salario_min' => $v->salario_min,
                        'salario_max' => $v->salario_max,
                        'habilidades' => $v->habilidad,
                        'experiencia' => $v->experiencia,
                        'fecha_publicacion' => $v->fecha_pub?->format('Y-m-d H:i:s'),
                        'vista_count' => $v->vista_count ?? 0,
                        'postulaciones_count' => $v->postulaciones_count ?? 0,
                        'empresa' => $empresa?->razon ?? '',
                        'empresa_razon' => $empresa?->razon,
                        'empresa_contacto' => $empresa?->contacto,
                    ];
                })
                ->values()
                ->all();
        });

        return response()->json([
            'ok' => true,
            'vacantes' => $vacantes,
        ]);
    }

    public function show(Request $request, ?int $id = null): JsonResponse
    {
        $vacanteId = $id ?? (int) $request->query('id', 0);

        if ($vacanteId <= 0) {
            return response()->json([
                'ok' => false,
                'msg' => 'ID de vacante requerido',
            ], 400);
        }

        $vacante = Vacante::with(['empresa'])->find($vacanteId);

        /** @var Usuario|null $viewer */
        $viewer = Auth::user();
        $empresa = $vacante?->empresa;
        $ownerUserId = $empresa?->usuario_id;
        $isOwner = $viewer !== null && $ownerUserId !== null && $viewer->id === $ownerUserId;

        if ($vacante === null || (! $vacante->activa && ! $isOwner)) {
            return response()->json([
                'ok' => false,
                'msg' => 'Vacante no encontrada',
            ], 404);
        }

        $registerView = in_array((string) $request->query('register_view', ''), ['1', 'true'], true);

        if ($registerView && ! $isOwner) {
            $viewerKey = $viewer !== null ? "u:{$viewer->id}" : 'ip:'.sha1((string) $request->ip());
            $cacheKey = "vacante-view:{$vacante->id}:{$viewerKey}";

            if (Cache::add($cacheKey, true, now()->addMinutes(10))) {
                $vacante->increment('vista_count');
                $vacante->refresh();
                Cache::forget('uniempleo:public-vacantes');

                if ($empresa !== null) {
                    VistaEmpresa::create([
                        'empresa_id' => $empresa->id,
                        'visitante_id' => $viewer?->id,
                        'created_at' => now(),
                    ]);
                }
            }
        }

        return response()->json([
            'ok' => true,
            'vacante' => [
                'id' => $vacante->id,
                'empresa_id' => $vacante->empresa_id,
                'titulo' => $vacante->titulo,
                'descripcion' => $vacante->descripcion,
                'area' => $vacante->area,
                'requisitos' => $vacante->requisitos,
                'ciudad' => $vacante->ciudad,
                'tipo' => $vacante->tipo,
                'jornada' => $vacante->jornada,
                'educacion' => $vacante->educacion,
                'modalidad' => $vacante->modalidad,
                'salario' => $vacante->salario,
                'salario_min' => $vacante->salario_min,
                'salario_max' => $vacante->salario_max,
                'habilidades' => $vacante->habilidad,
                'experiencia' => $vacante->experiencia,
                'fecha_publicacion' => $vacante->fecha_pub?->format('Y-m-d H:i:s'),
                'estado' => $vacante->estado ?? 'activa',
                'vista_count' => $vacante->vista_count ?? 0,
                'postulaciones_count' => $vacante->postulaciones_count ?? 0,
                'empresa' => $empresa?->razon ?? '',
                'empresa_razon' => $empresa?->razon,
                'empresa_contacto' => $empresa?->contacto,
            ],
        ]);
    }

    public function companyIndex(): JsonResponse
    {
        $empresa = $this->requireAuthenticatedEmpresa();
        if ($empresa instanceof JsonResponse) {
            return $empresa;
        }

        $vacantes = Vacante::where('empresa_id', $empresa->id)
            ->withCount('postulaciones')
            ->orderByDesc('fecha_pub')
            ->get()
            ->map(function (Vacante $v): array {
                return [
                    'id' => $v->id,
                    'titulo' => $v->titulo,
                    'descripcion' => $v->descripcion,
                    'ciudad' => $v->ciudad,
                    'tipo' => $v->tipo,
                    'modalidad' => $v->modalidad,
                    'salario' => $v->salario,
                    'fecha_publicacion' => $v->fecha_pub?->format('Y-m-d H:i:s'),
                    'activa' => (bool) $v->activa,
                    'estado' => $v->estado ?? ($v->activa ? 'activa' : 'pausada'),
                    'postulaciones_count' => $v->postulaciones_count ?? 0,
                    'vista_count' => $v->vista_count ?? 0,
                ];
            });

        return response()->json([
            'ok' => true,
            'vacantes' => $vacantes,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $empresa = $this->requireAuthenticatedEmpresa();
        if ($empresa instanceof JsonResponse) {
            return $empresa;
        }

        $titulo = trim((string) $request->input('titulo', ''));
        $descripcion = trim((string) $request->input('descripcion', ''));

        if ($titulo === '' || $descripcion === '') {
            return response()->json([
                'ok' => false,
                'msg' => 'Título y descripción son obligatorios',
            ], 422);
        }

        $salarioMin = trim((string) $request->input('salario_min', ''));
        $salarioMax = trim((string) $request->input('salario_max', ''));
        $salario = trim((string) $request->input('salario', ''));
        if ($salario === '' && ($salarioMin !== '' || $salarioMax !== '')) {
            $salario = ($salarioMin !== '' && $salarioMax !== '')
                ? "{$salarioMin} - {$salarioMax}"
                : ($salarioMin !== '' ? $salarioMin : $salarioMax);
        }

        $habilidades = trim((string) ($request->input('habilidades') ?? $request->input('habilidad', '')));

        $vacante = DB::transaction(function () use ($request, $empresa, $titulo, $descripcion, $salario, $salarioMin, $salarioMax, $habilidades): Vacante {
            $created = Vacante::create([
                'empresa_id' => $empresa->id,
                'titulo' => mb_substr($titulo, 0, 191),
                'descripcion' => $descripcion,
                'area' => $this->nullableTrim($request->input('area'), 100),
                'requisitos' => $this->nullableTrim($request->input('requisitos')),
                'ciudad' => $this->nullableTrim($request->input('ciudad'), 100),
                'tipo' => $this->nullableTrim($request->input('tipo'), 100),
                'jornada' => $this->nullableTrim($request->input('jornada'), 100),
                'educacion' => $this->nullableTrim($request->input('educacion'), 100),
                'modalidad' => $this->nullableTrim($request->input('modalidad'), 50) ?? 'Presencial',
                'salario' => $salario !== '' ? mb_substr($salario, 0, 100) : null,
                'salario_min' => $salarioMin !== '' ? mb_substr($salarioMin, 0, 50) : null,
                'salario_max' => $salarioMax !== '' ? mb_substr($salarioMax, 0, 50) : null,
                'habilidad' => $habilidades !== '' ? $habilidades : null,
                'experiencia' => $this->nullableTrim($request->input('experiencia'), 100),
                'fecha_pub' => now(),
                'activa' => true,
                'estado' => 'activa',
                'vista_count' => 0,
                'postulaciones_count' => 0,
            ]);

            Alerta::create([
                'usuario_id' => $empresa->usuario_id,
                'tipo' => 'success',
                'mensaje' => "Vacante \"{$created->titulo}\" publicada exitosamente",
                'created_at' => now(),
            ]);

            return $created;
        });

        $this->invalidatePublicCaches();

        return response()->json([
            'ok' => true,
            'id' => $vacante->id,
        ], 201);
    }

    public function update(Request $request): JsonResponse
    {
        $empresa = $this->requireAuthenticatedEmpresa();
        if ($empresa instanceof JsonResponse) {
            return $empresa;
        }

        $vacanteId = (int) $request->input('id', 0);
        $titulo = trim((string) $request->input('titulo', ''));
        $descripcion = trim((string) $request->input('descripcion', ''));

        if ($vacanteId <= 0 || $titulo === '' || $descripcion === '') {
            return response()->json([
                'ok' => false,
                'msg' => 'ID, título y descripción son obligatorios',
            ], 422);
        }

        $vacante = Vacante::where('id', $vacanteId)
            ->where('empresa_id', $empresa->id)
            ->first();

        if ($vacante === null) {
            return response()->json([
                'ok' => false,
                'msg' => 'Vacante no encontrada o no tienes permisos para editarla',
            ], 403);
        }

        $salarioMin = trim((string) $request->input('salario_min', ''));
        $salarioMax = trim((string) $request->input('salario_max', ''));
        $salario = trim((string) $request->input('salario', ''));
        if ($salario === '' && ($salarioMin !== '' || $salarioMax !== '')) {
            $salario = ($salarioMin !== '' && $salarioMax !== '')
                ? "{$salarioMin} - {$salarioMax}"
                : ($salarioMin !== '' ? $salarioMin : $salarioMax);
        }

        $habilidades = trim((string) ($request->input('habilidades') ?? $request->input('habilidad', '')));

        DB::transaction(function () use ($request, $vacante, $empresa, $titulo, $descripcion, $salario, $salarioMin, $salarioMax, $habilidades): void {
            $vacante->update([
                'titulo' => mb_substr($titulo, 0, 191),
                'descripcion' => $descripcion,
                'area' => $this->nullableTrim($request->input('area'), 100),
                'requisitos' => $this->nullableTrim($request->input('requisitos')),
                'ciudad' => $this->nullableTrim($request->input('ciudad'), 100),
                'tipo' => $this->nullableTrim($request->input('tipo'), 100),
                'jornada' => $this->nullableTrim($request->input('jornada'), 100),
                'educacion' => $this->nullableTrim($request->input('educacion'), 100),
                'modalidad' => $this->nullableTrim($request->input('modalidad'), 50) ?? $vacante->modalidad,
                'salario' => $salario !== '' ? mb_substr($salario, 0, 100) : null,
                'salario_min' => $salarioMin !== '' ? mb_substr($salarioMin, 0, 50) : null,
                'salario_max' => $salarioMax !== '' ? mb_substr($salarioMax, 0, 50) : null,
                'habilidad' => $habilidades !== '' ? $habilidades : null,
                'experiencia' => $this->nullableTrim($request->input('experiencia'), 100),
            ]);

            Alerta::create([
                'usuario_id' => $empresa->usuario_id,
                'tipo' => 'info',
                'mensaje' => "Vacante \"{$vacante->titulo}\" actualizada correctamente",
                'created_at' => now(),
            ]);
        });

        $this->invalidatePublicCaches();

        return response()->json([
            'ok' => true,
            'msg' => 'Vacante actualizada correctamente',
        ]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $empresa = $this->requireAuthenticatedEmpresa();
        if ($empresa instanceof JsonResponse) {
            return $empresa;
        }

        $vacanteId = (int) $request->input('id', 0);
        if ($vacanteId <= 0) {
            return response()->json([
                'ok' => false,
                'msg' => 'ID inválido',
            ], 400);
        }

        $vacante = Vacante::where('id', $vacanteId)
            ->where('empresa_id', $empresa->id)
            ->first();

        if ($vacante === null) {
            return response()->json([
                'ok' => false,
                'msg' => 'Vacante no encontrada o no pertenece a tu empresa',
            ], 403);
        }

        $titulo = $vacante->titulo;

        DB::transaction(function () use ($vacante, $empresa, $titulo): void {
            $vacante->delete();

            Alerta::create([
                'usuario_id' => $empresa->usuario_id,
                'tipo' => 'info',
                'mensaje' => "Vacante \"{$titulo}\" eliminada",
                'created_at' => now(),
            ]);
        });

        $this->invalidatePublicCaches();

        return response()->json([
            'ok' => true,
        ]);
    }

    public function toggleStatus(Request $request): JsonResponse
    {
        $empresa = $this->requireAuthenticatedEmpresa();
        if ($empresa instanceof JsonResponse) {
            return $empresa;
        }

        $vacanteId = (int) $request->input('id', 0);
        if ($vacanteId <= 0) {
            return response()->json([
                'ok' => false,
                'msg' => 'ID inválido',
            ], 400);
        }

        $vacante = Vacante::where('id', $vacanteId)
            ->where('empresa_id', $empresa->id)
            ->first();

        if ($vacante === null) {
            return response()->json([
                'ok' => false,
                'msg' => 'Vacante no encontrada o no pertenece a tu empresa',
            ], 403);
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

    private function invalidatePublicCaches(): void
    {
        Cache::forget('uniempleo:public-vacantes');
        Cache::forget('uniempleo:global-stats');
        Cache::forget('uniempleo:empresas-aliadas');
    }

    private function requireAuthenticatedEmpresa(): Empresa|JsonResponse
    {
        /** @var Usuario|null $user */
        $user = Auth::user();

        if ($user === null || $user->tipo !== 'empresa') {
            return response()->json([
                'ok' => false,
                'msg' => 'No autenticado como empresa',
            ], 401);
        }

        $empresa = $user->empresa;
        if ($empresa === null) {
            return response()->json([
                'ok' => false,
                'msg' => 'Empresa no encontrada',
            ], 404);
        }

        return $empresa;
    }

    private function nullableTrim(mixed $value, ?int $maxLength = null): ?string
    {
        $trimmed = trim((string) ($value ?? ''));

        if ($trimmed === '') {
            return null;
        }

        return $maxLength !== null ? mb_substr($trimmed, 0, $maxLength) : $trimmed;
    }
}
