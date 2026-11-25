<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Alerta;
use App\Models\CvArchivo;
use App\Models\Postulacion;
use App\Models\Usuario;
use App\Models\Vacante;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class PostulacionController extends Controller
{
    private const ALLOWED_STATUSES = [
        'enviada',
        'revision',
        'aceptada',
        'entrevista',
        'rechazada',
    ];

    public function store(Request $request): JsonResponse
    {
        /** @var Usuario|null $user */
        $user = Auth::user();

        if ($user === null || ! in_array($user->tipo, ['estudiante', 'egresado'], true)) {
            return response()->json([
                'ok' => false,
                'msg' => 'Debes iniciar sesión como estudiante o egresado para postularte',
            ], 401);
        }

        $vacanteId = (int) $request->input('vacante_id', 0);
        $mensaje = trim((string) $request->input('mensaje', ''));
        $disponibilidad = trim((string) $request->input('disponibilidad', ''));
        $fechaEntrevista = trim((string) $request->input('fecha_entrevista', ''));

        if ($vacanteId <= 0) {
            return response()->json([
                'ok' => false,
                'msg' => 'Vacante inválida',
            ], 422);
        }

        if ($request->hasFile('cv')) {
            $cvValidator = Validator::make($request->all(), [
                'cv' => ['file', 'mimes:pdf', 'mimetypes:application/pdf', 'max:5120'],
            ], [
                'cv.mimes' => 'El archivo CV debe ser un PDF válido.',
                'cv.mimetypes' => 'El archivo CV debe ser un PDF válido.',
                'cv.max' => 'El archivo CV no debe superar los 5 MB.',
            ]);

            if ($cvValidator->fails()) {
                return response()->json([
                    'ok' => false,
                    'msg' => $cvValidator->errors()->first(),
                ], 422);
            }
        }

        $extras = [];
        if ($disponibilidad !== '') {
            $extras[] = 'Disponibilidad: '.mb_substr($disponibilidad, 0, 60);
        }
        if ($fechaEntrevista !== '') {
            $extras[] = 'Entrevista sugerida: '.mb_substr($fechaEntrevista, 0, 30);
        }
        if ($extras !== []) {
            $suffix = '['.implode(' | ', $extras).']';
            $mensaje = $mensaje !== '' ? "{$mensaje}\n\n{$suffix}" : $suffix;
        }

        try {
            $result = DB::transaction(function () use ($request, $vacanteId, $user, $mensaje): Postulacion|JsonResponse {
                $vacante = Vacante::with('empresa')
                    ->whereKey($vacanteId)
                    ->lockForUpdate()
                    ->first();

                if ($vacante === null || ! $vacante->activa) {
                    return response()->json([
                        'ok' => false,
                        'msg' => 'Vacante no encontrada o inactiva',
                    ], 404);
                }

                $alreadyApplied = Postulacion::where('vacante_id', $vacante->id)
                    ->where('usuario_id', $user->id)
                    ->exists();

                if ($alreadyApplied) {
                    return response()->json([
                        'ok' => false,
                        'msg' => 'Ya te has postulado a esta vacante',
                    ], 409);
                }

                if ($request->hasFile('cv')) {
                    $cvPath = CvArchivo::storeForUser($user->id, $request->file('cv'));
                    if ($cvPath) {
                        if ($user->tipo === 'estudiante' && $user->estudiante !== null) {
                            $user->estudiante->cv_path = $cvPath;
                            $user->estudiante->save();
                        } elseif ($user->tipo === 'egresado' && $user->egresado !== null) {
                            $user->egresado->cv_path = $cvPath;
                            $user->egresado->save();
                        }
                    }
                }

                $created = Postulacion::create([
                    'vacante_id' => $vacante->id,
                    'usuario_id' => $user->id,
                    'mensaje' => $mensaje !== '' ? mb_substr($mensaje, 0, 2000) : null,
                    'estado' => 'enviada',
                    'created_at' => now(),
                ]);

                $vacante->increment('postulaciones_count');

                Alerta::create([
                    'usuario_id' => $user->id,
                    'tipo' => 'success',
                    'mensaje' => "Postulación enviada a \"{$vacante->titulo}\"",
                    'created_at' => now(),
                ]);

                if ($vacante->empresa?->usuario_id !== null) {
                    Alerta::create([
                        'usuario_id' => $vacante->empresa->usuario_id,
                        'tipo' => 'info',
                        'mensaje' => "Nueva postulación en tu vacante \"{$vacante->titulo}\"",
                        'created_at' => now(),
                    ]);
                }

                return $created;
            });
        } catch (UniqueConstraintViolationException) {
            return response()->json([
                'ok' => false,
                'msg' => 'Ya te has postulado a esta vacante',
            ], 409);
        }

        if ($result instanceof JsonResponse) {
            return $result;
        }

        Cache::forget('uniempleo:public-vacantes');

        return response()->json([
            'ok' => true,
            'id' => $result->id,
        ], 201);
    }

    public function myPostulaciones(): JsonResponse
    {
        /** @var Usuario|null $user */
        $user = Auth::user();

        if ($user === null) {
            return response()->json([
                'ok' => false,
                'msg' => 'No autenticado',
            ], 401);
        }

        $postulaciones = Postulacion::with(['vacante.empresa.usuario'])
            ->where('usuario_id', $user->id)
            ->orderByDesc('created_at')
            ->get()
            ->map(function (Postulacion $p): array {
                $v = $p->vacante;
                $empresa = $v?->empresa;
                $usuarioEmpresa = $empresa?->usuario;

                return [
                    'id' => $p->id,
                    'vacante_id' => $p->vacante_id,
                    'mensaje' => $p->mensaje,
                    'status' => $p->estado ?? 'enviada',
                    'created_at' => $p->created_at?->format('Y-m-d H:i:s'),
                    'titulo' => $v?->titulo,
                    'ciudad' => $v?->ciudad,
                    'modalidad' => $v?->modalidad,
                    'salario' => $v?->salario,
                    'empresa_id' => $empresa?->id,
                    'empresa_razon' => $empresa?->razon,
                    'empresa_contacto' => $empresa?->contacto,
                    'usuario_email' => $usuarioEmpresa?->email,
                ];
            });

        return response()->json([
            'ok' => true,
            'postulaciones' => $postulaciones,
        ]);
    }

    public function companyCandidates(): JsonResponse
    {
        /** @var Usuario|null $user */
        $user = Auth::user();

        if ($user === null || $user->tipo !== 'empresa' || $user->empresa === null) {
            return response()->json([
                'ok' => false,
                'msg' => 'No autorizado',
            ], 401);
        }

        $empresa = $user->empresa;

        $vacantes = Vacante::with(['postulaciones' => function ($q): void {
            $q->orderByDesc('created_at');
        }, 'postulaciones.usuario.estudiante', 'postulaciones.usuario.egresado'])
            ->where('empresa_id', $empresa->id)
            ->orderByDesc('fecha_pub')
            ->get()
            ->filter(fn (Vacante $v): bool => $v->postulaciones->isNotEmpty())
            ->values()
            ->map(function (Vacante $v): array {
                $candidatos = $v->postulaciones->map(function (Postulacion $p): array {
                    $u = $p->usuario;
                    $nombre = $this->resolveCandidateName($u);

                    return [
                        'postulacion_id' => $p->id,
                        'user_id' => $p->usuario_id,
                        'email' => $u?->email ?? '',
                        'tipo' => $u?->tipo ?? 'estudiante',
                        'nombre' => $nombre,
                        'fecha_postulacion' => $p->created_at?->format('Y-m-d H:i:s'),
                        'mensaje_postulacion' => $p->mensaje,
                        'estado' => $p->estado ?? 'enviada',
                    ];
                })->values()->all();

                return [
                    'id' => $v->id,
                    'titulo' => $v->titulo,
                    'descripcion' => $v->descripcion,
                    'candidatos' => $candidatos,
                ];
            });

        return response()->json([
            'ok' => true,
            'vacantes' => $vacantes,
        ]);
    }

    public function updateStatus(Request $request): JsonResponse
    {
        /** @var Usuario|null $user */
        $user = Auth::user();

        if ($user === null || $user->tipo !== 'empresa' || $user->empresa === null) {
            return response()->json([
                'ok' => false,
                'msg' => 'No autorizado',
            ], 401);
        }

        $postulacionId = (int) $request->input('postulacion_id', 0);
        $estado = strtolower(trim((string) $request->input('estado', '')));

        if ($postulacionId <= 0 || ! in_array($estado, self::ALLOWED_STATUSES, true)) {
            return response()->json([
                'ok' => false,
                'msg' => 'Parámetros inválidos',
            ], 422);
        }

        $postulacion = Postulacion::with('vacante')->find($postulacionId);

        if ($postulacion === null || $postulacion->vacante?->empresa_id !== $user->empresa->id) {
            return response()->json([
                'ok' => false,
                'msg' => 'Postulación no encontrada o no autorizada',
            ], 403);
        }

        DB::transaction(function () use ($postulacion, $estado): void {
            $postulacion->estado = $estado;
            $postulacion->save();

            $labels = [
                'enviada' => 'Enviada',
                'revision' => 'En Revisión',
                'aceptada' => 'Aceptada',
                'entrevista' => 'Entrevista',
                'rechazada' => 'Rechazada',
            ];
            $label = $labels[$estado] ?? $estado;
            $titulo = $postulacion->vacante?->titulo ?? 'Vacante';

            Alerta::create([
                'usuario_id' => $postulacion->usuario_id,
                'tipo' => in_array($estado, ['aceptada', 'entrevista'], true) ? 'success' : 'info',
                'mensaje' => "El estado de tu postulación a \"{$titulo}\" cambió a: {$label}",
                'created_at' => now(),
            ]);
        });

        return response()->json([
            'ok' => true,
            'postulacion_id' => $postulacion->id,
            'estado' => $estado,
        ]);
    }

    private function resolveCandidateName(?Usuario $u): string
    {
        if ($u === null) {
            return 'Candidato';
        }

        if ($u->tipo === 'estudiante' && $u->estudiante !== null) {
            $full = trim("{$u->estudiante->nombres} {$u->estudiante->apellidos}");
            if ($full !== '') {
                return $full;
            }
        }

        if ($u->tipo === 'egresado' && $u->egresado !== null) {
            $full = trim("{$u->egresado->nombres} {$u->egresado->apellidos}");
            if ($full !== '') {
                return $full;
            }
        }

        $userFull = trim("{$u->nombres} {$u->apellidos}");
        if ($userFull !== '') {
            return $userFull;
        }

        return explode('@', (string) $u->email)[0] ?: 'Candidato';
    }
}
