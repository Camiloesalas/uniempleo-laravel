<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Alerta;
use App\Models\Mensaje;
use App\Models\Postulacion;
use App\Models\Usuario;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class MensajeController extends Controller
{
    public function contactos(): JsonResponse
    {
        /** @var Usuario|null $user */
        $user = Auth::user();

        if ($user === null) {
            return response()->json([
                'ok' => false,
                'msg' => 'No autenticado',
            ], 401);
        }

        if ($user->tipo === 'empresa' && $user->empresa !== null) {
            $empresaId = $user->empresa->id;

            $postulaciones = Postulacion::with(['vacante', 'usuario.estudiante', 'usuario.egresado'])
                ->whereHas('vacante', function ($q) use ($empresaId): void {
                    $q->where('empresa_id', $empresaId);
                })
                ->orderByDesc('created_at')
                ->get();

            $seen = [];
            $contactos = [];

            foreach ($postulaciones as $p) {
                $cand = $p->usuario;
                if ($cand === null) {
                    continue;
                }

                $key = "{$cand->id}:{$p->vacante_id}";
                if (isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;

                $nombres = $cand->nombres ?? '';
                $apellidos = $cand->apellidos ?? '';
                if ($cand->tipo === 'estudiante' && $cand->estudiante !== null) {
                    $nombres = $cand->estudiante->nombres;
                    $apellidos = $cand->estudiante->apellidos;
                } elseif ($cand->tipo === 'egresado' && $cand->egresado !== null) {
                    $nombres = $cand->egresado->nombres;
                    $apellidos = $cand->egresado->apellidos;
                }

                $contactos[] = [
                    'id' => $cand->id,
                    'email' => $cand->email,
                    'tipo' => $cand->tipo,
                    'nombres' => $nombres ?: explode('@', $cand->email)[0],
                    'apellidos' => $apellidos,
                    'vacante_id' => $p->vacante_id,
                    'vacante_titulo' => $p->vacante?->titulo ?? '',
                ];
            }

            return response()->json([
                'ok' => true,
                'contactos' => $contactos,
            ]);
        }

        // Estudiante o egresado: listar empresas a cuyas vacantes se ha postulado o con las que tiene mensajes
        $postulaciones = Postulacion::with(['vacante.empresa.usuario'])
            ->where('usuario_id', $user->id)
            ->orderByDesc('created_at')
            ->get();

        $seen = [];
        $contactos = [];

        foreach ($postulaciones as $p) {
            $empresa = $p->vacante?->empresa;
            $empUser = $empresa?->usuario;
            if ($empresa === null || $empUser === null) {
                continue;
            }

            $key = "{$empUser->id}:{$p->vacante_id}";
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;

            $contactos[] = [
                'id' => $empUser->id,
                'email' => $empUser->email,
                'tipo' => 'empresa',
                'nombres' => $empresa->razon,
                'apellidos' => '',
                'vacante_id' => $p->vacante_id,
                'vacante_titulo' => $p->vacante?->titulo ?? '',
            ];
        }

        return response()->json([
            'ok' => true,
            'contactos' => $contactos,
        ]);
    }

    public function handle(Request $request): JsonResponse
    {
        /** @var Usuario|null $user */
        $user = Auth::user();

        if ($user === null) {
            return response()->json([
                'ok' => false,
                'msg' => 'No autenticado',
            ], 401);
        }

        $action = strtolower(trim((string) ($request->input('action') ?? $request->query('action', ''))));

        if ($action === 'enviar') {
            if (! $request->isMethod('post')) {
                return response()->json([
                    'ok' => false,
                    'msg' => 'Método no permitido. Usa POST para enviar mensajes.',
                ], 405);
            }

            $receptorId = (int) $request->input('receptor_id', 0);
            $contenido = trim((string) $request->input('contenido', ''));

            if ($receptorId <= 0 || $receptorId === $user->id) {
                return response()->json([
                    'ok' => false,
                    'msg' => 'Receptor inválido',
                ], 422);
            }

            if ($contenido === '') {
                return response()->json([
                    'ok' => false,
                    'msg' => 'El mensaje no puede estar vacío',
                ], 422);
            }

            if (mb_strlen($contenido) > 1000) {
                return response()->json([
                    'ok' => false,
                    'msg' => 'El mensaje es demasiado largo (máx. 1000 caracteres)',
                ], 422);
            }

            $receptor = Usuario::with('empresa')->find($receptorId);
            if ($receptor === null) {
                return response()->json([
                    'ok' => false,
                    'msg' => 'Receptor no encontrado',
                ], 404);
            }

            if (! $this->canMessage($user, $receptor)) {
                return response()->json([
                    'ok' => false,
                    'msg' => 'No tienes permiso para enviar mensajes a este usuario sin una postulación activa.',
                ], 403);
            }

            DB::transaction(function () use ($user, $receptor, $contenido): void {
                Mensaje::create([
                    'emisor_id' => $user->id,
                    'receptor_id' => $receptor->id,
                    'contenido' => $contenido,
                    'leido' => false,
                    'fecha' => now(),
                ]);

                $senderName = $this->resolveSenderName($user);

                Alerta::create([
                    'usuario_id' => $receptor->id,
                    'tipo' => 'info',
                    'mensaje' => "Nuevo mensaje de {$senderName}",
                    'created_at' => now(),
                ]);
            });

            return response()->json([
                'ok' => true,
            ]);
        }

        if ($action === 'cargar') {
            $otroId = (int) ($request->query('receptor_id') ?? $request->input('receptor_id', 0));

            if ($otroId <= 0 || $otroId === $user->id) {
                return response()->json([
                    'ok' => false,
                    'msg' => 'Receptor requerido',
                ], 422);
            }

            $otro = Usuario::with('empresa')->find($otroId);
            if ($otro === null) {
                return response()->json([
                    'ok' => false,
                    'msg' => 'Usuario no encontrado',
                ], 404);
            }

            $hasExistingThread = Mensaje::where(function ($q) use ($user, $otroId): void {
                $q->where('emisor_id', $user->id)->where('receptor_id', $otroId);
            })->orWhere(function ($q) use ($user, $otroId): void {
                $q->where('emisor_id', $otroId)->where('receptor_id', $user->id);
            })->exists();

            if (! $hasExistingThread && ! $this->canMessage($user, $otro)) {
                return response()->json([
                    'ok' => false,
                    'msg' => 'No tienes permiso para ver mensajes con este usuario.',
                ], 403);
            }

            $mensajes = Mensaje::where(function ($q) use ($user, $otroId): void {
                $q->where('emisor_id', $user->id)->where('receptor_id', $otroId);
            })->orWhere(function ($q) use ($user, $otroId): void {
                $q->where('emisor_id', $otroId)->where('receptor_id', $user->id);
            })
                ->orderBy('fecha')
                ->orderBy('id')
                ->get()
                ->map(fn (Mensaje $m): array => [
                    'id' => $m->id,
                    'emisor_id' => $m->emisor_id,
                    'contenido' => $m->contenido,
                    'fecha' => $m->fecha?->format('Y-m-d H:i:s'),
                    'leido' => $m->leido,
                ]);

            Mensaje::where('emisor_id', $otroId)
                ->where('receptor_id', $user->id)
                ->where('leido', false)
                ->update(['leido' => true]);

            $unreadRemaining = Mensaje::where('receptor_id', $user->id)
                ->where('leido', false)
                ->count();

            return response()->json([
                'ok' => true,
                'yo' => $user->id,
                'mensajes' => $mensajes,
                'mensajes_no_leidos' => $unreadRemaining,
            ]);
        }

        return response()->json([
            'ok' => false,
            'msg' => 'Acción inválida',
        ], 400);
    }

    private function canMessage(Usuario $sender, Usuario $recipient): bool
    {
        if ($sender->tipo === 'empresa' && $sender->empresa !== null && in_array($recipient->tipo, ['estudiante', 'egresado'], true)) {
            return Postulacion::where('usuario_id', $recipient->id)
                ->whereHas('vacante', function ($q) use ($sender): void {
                    $q->where('empresa_id', $sender->empresa->id);
                })
                ->exists();
        }

        if (in_array($sender->tipo, ['estudiante', 'egresado'], true) && $recipient->tipo === 'empresa' && $recipient->empresa !== null) {
            return Postulacion::where('usuario_id', $sender->id)
                ->whereHas('vacante', function ($q) use ($recipient): void {
                    $q->where('empresa_id', $recipient->empresa->id);
                })
                ->exists();
        }

        return false;
    }

    private function resolveSenderName(Usuario $user): string
    {
        if ($user->tipo === 'empresa' && $user->empresa !== null) {
            return $user->empresa->razon;
        }

        if ($user->tipo === 'estudiante' && $user->estudiante !== null) {
            return trim("{$user->estudiante->nombres} {$user->estudiante->apellidos}");
        }

        if ($user->tipo === 'egresado' && $user->egresado !== null) {
            return trim("{$user->egresado->nombres} {$user->egresado->apellidos}");
        }

        return explode('@', $user->email)[0] ?: 'Usuario';
    }
}
