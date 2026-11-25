<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Alerta;
use App\Models\CvArchivo;
use App\Models\Egresado;
use App\Models\Empresa;
use App\Models\Estudiante;
use App\Models\Mensaje;
use App\Models\Postulacion;
use App\Models\Usuario;
use App\Models\Vacante;
use App\Models\VistaEmpresa;
use App\Models\VistaPerfil;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PerfilController extends Controller
{
    private const MONTH_NAMES = [
        1 => 'Ene', 2 => 'Feb', 3 => 'Mar', 4 => 'Abr',
        5 => 'May', 6 => 'Jun', 7 => 'Jul', 8 => 'Ago',
        9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dic',
    ];

    public function globalStats(): JsonResponse
    {
        /** @var Usuario|null $user */
        $user = Auth::user();

        $publicCounts = Cache::remember('uniempleo:global-stats', 60, static fn (): array => [
            'vacantes' => Vacante::where('activa', true)->count(),
            'estudiantes' => Estudiante::count(),
            'empresas' => Empresa::count(),
            'egresados' => Egresado::count(),
        ]);

        $alertasCount = $user !== null
            ? Alerta::where('usuario_id', $user->id)->count()
            : 0;

        $vistasCount = $user !== null
            ? VistaPerfil::where('usuario_id', $user->id)->count()
            : 0;

        return response()->json([
            'ok' => true,
            'counts' => [
                'vacantes' => $publicCounts['vacantes'],
                'estudiantes' => $publicCounts['estudiantes'],
                'empresas' => $publicCounts['empresas'],
                'egresados' => $publicCounts['egresados'],
                'alertas' => $alertasCount,
            ],
            'vistas' => $vistasCount,
        ]);
    }

    public function studentInfo(): JsonResponse
    {
        /** @var Usuario|null $user */
        $user = Auth::user();

        if ($user === null || $user->tipo !== 'estudiante') {
            return response()->json([
                'ok' => false,
                'msg' => 'No autenticado como estudiante',
            ], 401);
        }

        $est = $user->estudiante;

        $postStats = Postulacion::where('usuario_id', $user->id)
            ->selectRaw("COUNT(*) as total, COALESCE(SUM(CASE WHEN estado = 'entrevista' THEN 1 ELSE 0 END), 0) as entrevistas")
            ->first();
        $postulacionesCount = (int) ($postStats->total ?? 0);
        $entrevistasCount = (int) ($postStats->entrevistas ?? 0);
        $vistasCount = VistaPerfil::where('usuario_id', $user->id)->count();

        return response()->json([
            'ok' => true,
            'profile' => [
                'id' => $est?->id,
                'usuario_id' => $user->id,
                'nombres' => $est?->nombres ?? $user->nombres ?? '',
                'apellidos' => $est?->apellidos ?? $user->apellidos ?? '',
                'cedula' => $est?->cedula ?? '',
                'codigo' => $est?->codigo ?? '',
                'email' => $est?->correo ?: $user->email,
                'correo' => $est?->correo ?: $user->email,
                'telefono' => $est?->telefono ?? '',
                'ciudad' => $est?->ciudad ?? '',
                'programa' => $est?->programa ?? '',
                'semestre' => $est?->semestre ?? '',
                'promedio' => $est?->promedio ?? '',
                'apto_practicas' => (int) ($est?->apto_practicas ?? false),
                'cv_path' => $est?->cv_path,
            ],
            'postulaciones' => $postulacionesCount,
            'entrevistas' => $entrevistasCount,
            'vistas' => $vistasCount,
            'mensajes_no_leidos' => Mensaje::where('receptor_id', $user->id)->where('leido', false)->count(),
        ]);
    }

    public function studentDetailedStats(): JsonResponse
    {
        /** @var Usuario|null $user */
        $user = Auth::user();

        if ($user === null || $user->tipo !== 'estudiante') {
            return response()->json([
                'ok' => false,
                'msg' => 'No autorizado',
            ], 401);
        }

        return response()->json([
            'ok' => true,
            'postulaciones_por_mes' => $this->buildPostulacionesPorMesForUser($user->id),
        ]);
    }

    public function updateStudentProfile(Request $request): JsonResponse
    {
        /** @var Usuario|null $user */
        $user = Auth::user();

        if ($user === null || $user->tipo !== 'estudiante') {
            return response()->json([
                'ok' => false,
                'msg' => 'No autorizado',
            ], 401);
        }

        if ($request->hasFile('cv')) {
            $validator = Validator::make($request->all(), [
                'cv' => ['file', 'mimes:pdf', 'mimetypes:application/pdf', 'max:5120'],
            ], [
                'cv.mimes' => 'Solo se permiten archivos PDF.',
                'cv.mimetypes' => 'Solo se permiten archivos PDF.',
                'cv.max' => 'El archivo CV no debe superar los 5 MB.',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'ok' => false,
                    'msg' => $validator->errors()->first(),
                ], 422);
            }
        }

        $est = $user->estudiante ?? new Estudiante(['usuario_id' => $user->id]);

        $nombres = trim((string) $request->input('nombres', $est->nombres ?? ''));
        $apellidos = trim((string) $request->input('apellidos', $est->apellidos ?? ''));
        $cedula = trim((string) $request->input('cedula', $est->cedula ?? ''));
        $codigo = trim((string) $request->input('codigo', $est->codigo ?? ''));
        $correo = trim((string) $request->input('correo', $est->correo ?? $user->email));
        $telefono = trim((string) $request->input('telefono', $est->telefono ?? ''));
        $ciudad = trim((string) $request->input('ciudad', $est->ciudad ?? ''));
        $programa = trim((string) $request->input('programa', $est->programa ?? ''));
        $semestre = trim((string) $request->input('semestre', $est->semestre ?? ''));
        $promedio = trim((string) $request->input('promedio', $est->promedio ?? ''));
        $aptoPracticas = $request->has('apto_practicas')
            ? in_array((string) $request->input('apto_practicas'), ['1', 'true'], true)
            : (bool) $est->apto_practicas;

        if ($correo !== '' && ! filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            return response()->json([
                'ok' => false,
                'msg' => 'El formato del correo electrónico no es válido',
            ], 422);
        }

        if ($cedula !== '' && Estudiante::where('cedula', $cedula)->where('usuario_id', '!=', $user->id)->exists()) {
            return response()->json([
                'ok' => false,
                'msg' => 'La cédula ya está registrada por otro estudiante',
            ], 409);
        }

        if ($codigo !== '' && Estudiante::where('codigo', $codigo)->where('usuario_id', '!=', $user->id)->exists()) {
            return response()->json([
                'ok' => false,
                'msg' => 'El código estudiantil ya está registrado por otro estudiante',
            ], 409);
        }

        $oldCvPath = $est->cv_path;
        $cvPath = $oldCvPath;
        $uploadedNewCv = false;
        if ($request->hasFile('cv')) {
            $cvPath = CvArchivo::storeForUser($user->id, $request->file('cv'));
            $uploadedNewCv = true;
        }

        DB::transaction(function () use ($user, $est, $nombres, $apellidos, $cedula, $codigo, $correo, $telefono, $ciudad, $programa, $semestre, $promedio, $aptoPracticas, $cvPath, $oldCvPath, $uploadedNewCv): void {
            $est->fill([
                'usuario_id' => $user->id,
                'nombres' => mb_substr($nombres, 0, 150),
                'apellidos' => mb_substr($apellidos, 0, 150),
                'cedula' => mb_substr($cedula, 0, 30),
                'codigo' => mb_substr($codigo, 0, 50),
                'correo' => mb_substr($correo !== '' ? $correo : $user->email, 0, 191),
                'telefono' => $telefono !== '' ? mb_substr($telefono, 0, 30) : null,
                'ciudad' => $ciudad !== '' ? mb_substr($ciudad, 0, 100) : null,
                'programa' => $programa !== '' ? mb_substr($programa, 0, 150) : null,
                'semestre' => $semestre !== '' ? mb_substr($semestre, 0, 30) : null,
                'promedio' => $promedio !== '' ? mb_substr($promedio, 0, 20) : null,
                'apto_practicas' => $aptoPracticas,
                'cv_path' => $cvPath,
            ]);
            $est->save();

            if ($nombres !== '') {
                $user->nombres = mb_substr($nombres, 0, 150);
            }
            if ($apellidos !== '') {
                $user->apellidos = mb_substr($apellidos, 0, 150);
            }
            $user->save();

            Alerta::create([
                'usuario_id' => $user->id,
                'tipo' => 'info',
                'mensaje' => 'Tu perfil ha sido actualizado correctamente',
                'created_at' => now(),
            ]);

            if ($uploadedNewCv && $oldCvPath && $oldCvPath !== $cvPath && str_starts_with($oldCvPath, 'cvs/')) {
                DB::afterCommit(function () use ($oldCvPath): void {
                    if (Storage::disk('local')->exists($oldCvPath)) {
                        Storage::disk('local')->delete($oldCvPath);
                    }
                });
            }
        });

        return response()->json([
            'ok' => true,
            'msg' => 'Perfil actualizado exitosamente',
        ]);
    }

    public function egresadoInfo(): JsonResponse
    {
        /** @var Usuario|null $user */
        $user = Auth::user();

        if ($user === null || $user->tipo !== 'egresado') {
            return response()->json([
                'ok' => false,
                'msg' => 'No autenticado como egresado',
            ], 401);
        }

        $egr = $user->egresado;

        $postStats = Postulacion::where('usuario_id', $user->id)
            ->selectRaw("COUNT(*) as total, COALESCE(SUM(CASE WHEN estado = 'entrevista' THEN 1 ELSE 0 END), 0) as entrevistas")
            ->first();
        $postulacionesCount = (int) ($postStats->total ?? 0);
        $entrevistasCount = (int) ($postStats->entrevistas ?? 0);
        $vistasCount = VistaPerfil::where('usuario_id', $user->id)->count();

        return response()->json([
            'ok' => true,
            'profile' => [
                'id' => $egr?->id,
                'usuario_id' => $user->id,
                'nombres' => $egr?->nombres ?? $user->nombres ?? '',
                'apellidos' => $egr?->apellidos ?? $user->apellidos ?? '',
                'cedula' => $egr?->cedula ?? '',
                'codigo' => $egr?->codigo ?? '',
                'email' => $egr?->correo ?: $user->email,
                'correo' => $egr?->correo ?: $user->email,
                'telefono' => $egr?->telefono ?? '',
                'ciudad' => $egr?->ciudad ?? '',
                'programa' => $egr?->programa ?? '',
                'titulo' => $egr?->titulo ?? '',
                'experiencia' => $egr?->experiencia ?? '',
                'anio_grado' => $egr?->anio_grado ?? '',
                'cv_path' => $egr?->cv_path,
            ],
            'postulaciones' => $postulacionesCount,
            'entrevistas' => $entrevistasCount,
            'vistas' => $vistasCount,
            'mensajes_no_leidos' => Mensaje::where('receptor_id', $user->id)->where('leido', false)->count(),
        ]);
    }

    public function egresadoDetailedStats(): JsonResponse
    {
        /** @var Usuario|null $user */
        $user = Auth::user();

        if ($user === null || $user->tipo !== 'egresado') {
            return response()->json([
                'ok' => false,
                'msg' => 'No autorizado',
            ], 401);
        }

        return response()->json([
            'ok' => true,
            'postulaciones_por_mes' => $this->buildPostulacionesPorMesForUser($user->id),
        ]);
    }

    public function updateEgresadoProfile(Request $request): JsonResponse
    {
        /** @var Usuario|null $user */
        $user = Auth::user();

        if ($user === null || $user->tipo !== 'egresado') {
            return response()->json([
                'ok' => false,
                'msg' => 'No autorizado',
            ], 401);
        }

        if ($request->hasFile('cv')) {
            $validator = Validator::make($request->all(), [
                'cv' => ['file', 'mimes:pdf', 'mimetypes:application/pdf', 'max:5120'],
            ], [
                'cv.mimes' => 'Solo se permiten archivos PDF.',
                'cv.mimetypes' => 'Solo se permiten archivos PDF.',
                'cv.max' => 'El archivo CV no debe superar los 5 MB.',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'ok' => false,
                    'msg' => $validator->errors()->first(),
                ], 422);
            }
        }

        $egr = $user->egresado ?? new Egresado(['usuario_id' => $user->id]);

        $nombres = trim((string) $request->input('nombres', $egr->nombres ?? ''));
        $apellidos = trim((string) $request->input('apellidos', $egr->apellidos ?? ''));
        $cedula = trim((string) $request->input('cedula', $egr->cedula ?? ''));
        $codigo = trim((string) $request->input('codigo', $egr->codigo ?? ''));
        $correo = trim((string) $request->input('correo', $egr->correo ?? $user->email));
        $telefono = trim((string) $request->input('telefono', $egr->telefono ?? ''));
        $ciudad = trim((string) $request->input('ciudad', $egr->ciudad ?? ''));
        $programa = trim((string) $request->input('programa', $egr->programa ?? ''));
        $titulo = trim((string) $request->input('titulo', $egr->titulo ?? ''));
        $experiencia = trim((string) $request->input('experiencia', $egr->experiencia ?? ''));
        $anioGrado = trim((string) $request->input('anio_grado', $egr->anio_grado ?? ''));

        if ($correo !== '' && ! filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            return response()->json([
                'ok' => false,
                'msg' => 'El formato del correo electrónico no es válido',
            ], 422);
        }

        if ($cedula !== '' && Egresado::where('cedula', $cedula)->where('usuario_id', '!=', $user->id)->exists()) {
            return response()->json([
                'ok' => false,
                'msg' => 'La cédula ya está registrada por otro egresado',
            ], 409);
        }

        $oldCvPath = $egr->cv_path;
        $cvPath = $oldCvPath;
        $uploadedNewCv = false;
        if ($request->hasFile('cv')) {
            $cvPath = CvArchivo::storeForUser($user->id, $request->file('cv'));
            $uploadedNewCv = true;
        }

        DB::transaction(function () use ($user, $egr, $nombres, $apellidos, $cedula, $codigo, $correo, $telefono, $ciudad, $programa, $titulo, $experiencia, $anioGrado, $cvPath, $oldCvPath, $uploadedNewCv): void {
            $egr->fill([
                'usuario_id' => $user->id,
                'nombres' => mb_substr($nombres, 0, 150),
                'apellidos' => mb_substr($apellidos, 0, 150),
                'cedula' => mb_substr($cedula, 0, 30),
                'codigo' => $codigo !== '' ? mb_substr($codigo, 0, 50) : null,
                'correo' => mb_substr($correo !== '' ? $correo : $user->email, 0, 191),
                'telefono' => $telefono !== '' ? mb_substr($telefono, 0, 30) : null,
                'ciudad' => $ciudad !== '' ? mb_substr($ciudad, 0, 100) : null,
                'programa' => $programa !== '' ? mb_substr($programa, 0, 150) : null,
                'titulo' => $titulo !== '' ? mb_substr($titulo, 0, 150) : null,
                'experiencia' => $experiencia !== '' ? mb_substr($experiencia, 0, 5000) : null,
                'anio_grado' => $anioGrado !== '' ? mb_substr($anioGrado, 0, 10) : null,
                'cv_path' => $cvPath,
            ]);
            $egr->save();

            if ($nombres !== '') {
                $user->nombres = mb_substr($nombres, 0, 150);
            }
            if ($apellidos !== '') {
                $user->apellidos = mb_substr($apellidos, 0, 150);
            }
            $user->save();

            Alerta::create([
                'usuario_id' => $user->id,
                'tipo' => 'info',
                'mensaje' => 'Tu perfil ha sido actualizado correctamente',
                'created_at' => now(),
            ]);

            if ($uploadedNewCv && $oldCvPath && $oldCvPath !== $cvPath && str_starts_with($oldCvPath, 'cvs/')) {
                DB::afterCommit(function () use ($oldCvPath): void {
                    if (Storage::disk('local')->exists($oldCvPath)) {
                        Storage::disk('local')->delete($oldCvPath);
                    }
                });
            }
        });

        return response()->json([
            'ok' => true,
            'msg' => 'Perfil actualizado exitosamente',
        ]);
    }

    public function companyInfo(): JsonResponse
    {
        /** @var Usuario|null $user */
        $user = Auth::user();

        if ($user === null || $user->tipo !== 'empresa' || $user->empresa === null) {
            return response()->json([
                'ok' => false,
                'msg' => 'No autenticado como empresa',
            ], 401);
        }

        $emp = $user->empresa;

        $vacStats = Vacante::where('empresa_id', $emp->id)
            ->selectRaw('COALESCE(SUM(CASE WHEN activa THEN 1 ELSE 0 END), 0) as activas, COALESCE(SUM(vista_count), 0) as vistas')
            ->first();
        $vacantesCount = (int) ($vacStats->activas ?? 0);
        $vistasCount = (int) ($vacStats->vistas ?? 0);
        $candidatosCount = (int) Postulacion::join('vacantes', 'vacantes.id', '=', 'postulaciones.vacante_id')
            ->where('vacantes.empresa_id', $emp->id)
            ->distinct('postulaciones.usuario_id')
            ->count('postulaciones.usuario_id');

        return response()->json([
            'ok' => true,
            'profile' => [
                'id' => $emp->id,
                'usuario_id' => $user->id,
                'razon' => $emp->razon,
                'nit' => $emp->nit,
                'contacto' => $emp->contacto,
                'cargo' => $emp->cargo,
                'telefono' => $emp->telefono,
                'ciudad' => $emp->ciudad,
                'sector' => $emp->sector,
                'tamanio' => $emp->tamanio,
                'num_empleados' => $emp->num_empleados,
                'email' => $user->email,
            ],
            'vacantes' => $vacantesCount,
            'candidatos' => $candidatosCount,
            'vistas' => $vistasCount,
            'mensajes_no_leidos' => Mensaje::where('receptor_id', $user->id)->where('leido', false)->count(),
        ]);
    }

    public function companyStats(): JsonResponse
    {
        /** @var Usuario|null $user */
        $user = Auth::user();

        if ($user === null || $user->tipo !== 'empresa' || $user->empresa === null) {
            return response()->json([
                'ok' => false,
                'msg' => 'No autorizado',
            ], 401);
        }

        $emp = $user->empresa;

        $vacStats = Vacante::where('empresa_id', $emp->id)
            ->selectRaw('COALESCE(SUM(CASE WHEN activa THEN 1 ELSE 0 END), 0) as activas, COALESCE(SUM(vista_count), 0) as vistas')
            ->first();
        $postStats = Postulacion::join('vacantes', 'vacantes.id', '=', 'postulaciones.vacante_id')
            ->where('vacantes.empresa_id', $emp->id)
            ->selectRaw("COUNT(DISTINCT postulaciones.usuario_id) as candidatos, COALESCE(SUM(CASE WHEN postulaciones.estado = 'entrevista' THEN 1 ELSE 0 END), 0) as entrevistas")
            ->first();

        $vacantesActivas = (int) ($vacStats->activas ?? 0);
        $totalVistas = (int) ($vacStats->vistas ?? 0);
        $totalCandidatos = (int) ($postStats->candidatos ?? 0);
        $entrevistas = (int) ($postStats->entrevistas ?? 0);

        return response()->json([
            'ok' => true,
            'stats' => [
                'vacantes' => $vacantesActivas,
                'candidatos' => $totalCandidatos,
                'vistas' => $totalVistas,
                'entrevistas' => $entrevistas,
            ],
            'mensajes_no_leidos' => Mensaje::where('receptor_id', $user->id)->where('leido', false)->count(),
            'user_id' => $user->id,
        ]);
    }

    public function companyDetailedStats(): JsonResponse
    {
        /** @var Usuario|null $user */
        $user = Auth::user();

        if ($user === null || $user->tipo !== 'empresa' || $user->empresa === null) {
            return response()->json([
                'ok' => false,
                'msg' => 'No autorizado',
            ], 401);
        }

        $emp = $user->empresa;

        $sixMonthsStart = Carbon::now()->startOfMonth()->subMonths(5);
        $timestamps = Postulacion::join('vacantes', 'vacantes.id', '=', 'postulaciones.vacante_id')
            ->where('vacantes.empresa_id', $emp->id)
            ->where('postulaciones.created_at', '>=', $sixMonthsStart)
            ->pluck('postulaciones.created_at');

        $countsByMonth = [];
        foreach ($timestamps as $ts) {
            if ($ts !== null) {
                $key = Carbon::parse($ts)->format('Y-m');
                $countsByMonth[$key] = ($countsByMonth[$key] ?? 0) + 1;
            }
        }

        $postulacionesPorMes = [];
        for ($i = 5; $i >= 0; $i--) {
            $monthStart = Carbon::now()->startOfMonth()->subMonths($i);
            $key = $monthStart->format('Y-m');

            $postulacionesPorMes[] = [
                'month' => $key,
                'label' => self::MONTH_NAMES[(int) $monthStart->format('n')] ?? $monthStart->format('M'),
                'count' => $countsByMonth[$key] ?? 0,
            ];
        }

        $vacantesRaw = Vacante::where('empresa_id', $emp->id)
            ->where('activa', true)
            ->orderByDesc('vista_count')
            ->limit(5)
            ->get();

        $maxVistas = max(1, (int) ($vacantesRaw->max('vista_count') ?? 0));

        $vacantesPorVistas = $vacantesRaw->map(fn (Vacante $v): array => [
            'titulo' => $v->titulo,
            'vista_count' => $v->vista_count ?? 0,
            'percentage' => $maxVistas > 0 ? (int) round((($v->vista_count ?? 0) / $maxVistas) * 100) : 0,
        ])->values()->all();

        return response()->json([
            'ok' => true,
            'postulaciones_por_mes' => $postulacionesPorMes,
            'vacantes_por_vistas' => $vacantesPorVistas,
        ]);
    }

    public function companyDashboardData(): JsonResponse
    {
        /** @var Usuario|null $user */
        $user = Auth::user();

        if ($user === null || $user->tipo !== 'empresa' || $user->empresa === null) {
            return response()->json([
                'ok' => false,
                'msg' => 'No autorizado',
            ], 401);
        }

        $emp = $user->empresa;

        $recentPostulaciones = Postulacion::with(['vacante', 'usuario.estudiante', 'usuario.egresado'])
            ->whereHas('vacante', function ($q) use ($emp): void {
                $q->where('empresa_id', $emp->id);
            })
            ->orderByDesc('created_at')
            ->limit(15)
            ->get();

        $seenUsers = [];
        $topCandidatos = [];

        foreach ($recentPostulaciones as $p) {
            $u = $p->usuario;
            if ($u === null || isset($seenUsers[$u->id])) {
                continue;
            }
            $seenUsers[$u->id] = true;

            $nombre = $this->resolveUserFullName($u);
            $carrera = 'Sin especificar';
            if ($u->tipo === 'estudiante' && $u->estudiante !== null) {
                $carrera = $u->estudiante->programa ?: 'Estudiante';
            } elseif ($u->tipo === 'egresado' && $u->egresado !== null) {
                $carrera = $u->egresado->programa ?: 'Egresado';
            }

            $parts = preg_split('/\s+/', trim($nombre)) ?: [];
            $iniciales = '';
            foreach (array_slice($parts, 0, 2) as $part) {
                if ($part !== '') {
                    $iniciales .= mb_strtoupper(mb_substr($part, 0, 1));
                }
            }
            if ($iniciales === '') {
                $iniciales = 'CA';
            }

            $topCandidatos[] = [
                'nombre' => $nombre,
                'carrera' => $carrera,
                'iniciales' => $iniciales,
                'match' => $this->calculateQuickMatch($u, $p->vacante).'%',
                'fecha_postulacion' => $p->created_at?->format('Y-m-d H:i:s'),
            ];

            if (count($topCandidatos) >= 3) {
                break;
            }
        }

        $actividadReciente = [];

        foreach ($recentPostulaciones->take(3) as $p) {
            $u = $p->usuario;
            $nombre = e($u !== null ? $this->resolveUserFullName($u) : 'Candidato');
            $titulo = e($p->vacante?->titulo ?? 'Vacante');

            $actividadReciente[] = [
                'tipo' => 'postulacion',
                'mensaje' => "Nueva postulación de <strong>{$nombre}</strong> para {$titulo}",
                'fecha' => $p->created_at?->format('Y-m-d H:i:s') ?? now()->format('Y-m-d H:i:s'),
                'color' => 'var(--success)',
            ];
        }

        $recentVacantes = Vacante::where('empresa_id', $emp->id)
            ->orderByDesc('fecha_pub')
            ->limit(2)
            ->get();

        foreach ($recentVacantes as $v) {
            $titulo = e($v->titulo);
            $actividadReciente[] = [
                'tipo' => 'vacante',
                'mensaje' => "Vacante <strong>{$titulo}</strong> publicada",
                'fecha' => $v->fecha_pub?->format('Y-m-d H:i:s') ?? now()->format('Y-m-d H:i:s'),
                'color' => 'var(--gold)',
            ];
        }

        usort($actividadReciente, fn (array $a, array $b): int => strtotime($b['fecha']) <=> strtotime($a['fecha']));
        $actividadReciente = array_slice($actividadReciente, 0, 4);

        return response()->json([
            'ok' => true,
            'top_candidatos' => $topCandidatos,
            'actividad_reciente' => $actividadReciente,
        ]);
    }

    public function updateCompanyProfile(Request $request): JsonResponse
    {
        /** @var Usuario|null $user */
        $user = Auth::user();

        if ($user === null || $user->tipo !== 'empresa' || $user->empresa === null) {
            return response()->json([
                'ok' => false,
                'msg' => 'No autorizado',
            ], 401);
        }

        $emp = $user->empresa;

        $razon = trim((string) $request->input('razon', $emp->razon));
        $nit = trim((string) $request->input('nit', $emp->nit));
        $sector = trim((string) $request->input('sector', $emp->sector ?? ''));
        $ciudad = trim((string) $request->input('ciudad', $emp->ciudad ?? ''));
        $tamanio = trim((string) $request->input('tamanio', $emp->tamanio ?? ''));
        $contacto = trim((string) $request->input('contacto', $emp->contacto ?? ''));
        $cargo = trim((string) $request->input('cargo', $emp->cargo ?? ''));
        $telefono = trim((string) $request->input('telefono', $emp->telefono ?? ''));

        if ($razon === '' || $nit === '') {
            return response()->json([
                'ok' => false,
                'msg' => 'La razón social y el NIT son obligatorios',
            ], 422);
        }

        if (Empresa::where('nit', $nit)->where('id', '!=', $emp->id)->exists()) {
            return response()->json([
                'ok' => false,
                'msg' => 'El NIT ya está registrado por otra empresa',
            ], 409);
        }

        DB::transaction(function () use ($user, $emp, $razon, $nit, $sector, $ciudad, $tamanio, $contacto, $cargo, $telefono): void {
            $emp->update([
                'razon' => mb_substr($razon, 0, 200),
                'nit' => mb_substr($nit, 0, 50),
                'sector' => $sector !== '' ? mb_substr($sector, 0, 100) : null,
                'ciudad' => $ciudad !== '' ? mb_substr($ciudad, 0, 100) : null,
                'tamanio' => $tamanio !== '' ? mb_substr($tamanio, 0, 50) : null,
                'contacto' => $contacto !== '' ? mb_substr($contacto, 0, 150) : null,
                'cargo' => $cargo !== '' ? mb_substr($cargo, 0, 100) : null,
                'telefono' => $telefono !== '' ? mb_substr($telefono, 0, 30) : null,
            ]);

            $user->nombres = mb_substr($razon, 0, 150);
            $user->save();

            Alerta::create([
                'usuario_id' => $user->id,
                'tipo' => 'info',
                'mensaje' => 'El perfil de tu empresa ha sido actualizado',
                'created_at' => now(),
            ]);
        });

        Cache::forget('uniempleo:empresas-aliadas');
        Cache::forget('uniempleo:public-vacantes');

        return response()->json([
            'ok' => true,
            'msg' => 'Perfil actualizado exitosamente',
        ]);
    }

    public function empresaPublic(Request $request, ?int $id = null): JsonResponse
    {
        $empresaId = $id ?? (int) $request->query('id', 0);

        if ($empresaId <= 0) {
            return response()->json([
                'ok' => false,
                'msg' => 'ID de empresa inválido',
            ], 400);
        }

        $empresa = Empresa::find($empresaId);
        if ($empresa === null) {
            return response()->json([
                'ok' => false,
                'msg' => 'Empresa no encontrada',
            ], 404);
        }

        $vacantesActivas = Vacante::where('empresa_id', $empresa->id)
            ->where('activa', true)
            ->count();

        $registerView = in_array((string) $request->query('register_view', ''), ['1', 'true'], true);
        if ($registerView) {
            /** @var Usuario|null $viewer */
            $viewer = Auth::user();
            if ($viewer === null || $viewer->id !== $empresa->usuario_id) {
                $viewerKey = $viewer !== null ? "u:{$viewer->id}" : 'ip:'.sha1((string) $request->ip());
                $cacheKey = "empresa-view:{$empresa->id}:{$viewerKey}";

                if (Cache::add($cacheKey, true, now()->addMinutes(10))) {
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
            'empresa' => [
                'id' => $empresa->id,
                'razon' => $empresa->razon,
                'ciudad' => $empresa->ciudad,
                'sector' => $empresa->sector,
                'tamanio' => $empresa->tamanio,
                'empleados' => $empresa->num_empleados,
                'contacto' => $empresa->contacto,
                'telefono' => $empresa->telefono,
                'vacantes_activas' => $vacantesActivas,
            ],
        ]);
    }

    public function candidatoProfile(Request $request): JsonResponse
    {
        /** @var Usuario|null $viewer */
        $viewer = Auth::user();

        if ($viewer === null || $viewer->tipo !== 'empresa' || $viewer->empresa === null) {
            return response()->json([
                'ok' => false,
                'msg' => 'No autorizado',
            ], 401);
        }

        $candidateId = (int) $request->query('id', 0);
        if ($candidateId <= 0) {
            return response()->json([
                'ok' => false,
                'msg' => 'ID de usuario inválido',
            ], 400);
        }

        $candidato = Usuario::with(['estudiante', 'egresado'])->find($candidateId);

        if ($candidato === null || ! in_array($candidato->tipo, ['estudiante', 'egresado'], true)) {
            return response()->json([
                'ok' => false,
                'msg' => 'Candidato no encontrado',
            ], 404);
        }

        // Verify the candidate has applied to at least one vacancy of this company (IDOR prevention)
        $hasAppliedToCompany = Postulacion::where('usuario_id', $candidato->id)
            ->whereHas('vacante', function ($q) use ($viewer): void {
                $q->where('empresa_id', $viewer->empresa->id);
            })
            ->exists();

        if (! $hasAppliedToCompany) {
            return response()->json([
                'ok' => false,
                'msg' => 'No tienes permiso para ver este perfil porque el usuario no se ha postulado a tus vacantes',
            ], 403);
        }

        // Deduplicate profile view logging per company-candidate pair per day
        $alreadyViewedToday = VistaPerfil::where('usuario_id', $candidato->id)
            ->where('visto_por', $viewer->id)
            ->where('created_at', '>=', now()->startOfDay())
            ->exists();

        if (! $alreadyViewedToday) {
            VistaPerfil::create([
                'usuario_id' => $candidato->id,
                'visto_por' => $viewer->id,
                'created_at' => now(),
            ]);

            $empresaNombre = $viewer->empresa->razon ?: 'Una empresa';
            Alerta::create([
                'usuario_id' => $candidato->id,
                'tipo' => 'info',
                'mensaje' => "{$empresaNombre} ha visto tu perfil",
                'created_at' => now(),
            ]);
        }

        if ($candidato->tipo === 'estudiante') {
            $est = $candidato->estudiante;
            $nombres = $est?->nombres ?? $candidato->nombres ?? '';
            $apellidos = $est?->apellidos ?? $candidato->apellidos ?? '';

            return response()->json([
                'ok' => true,
                'profile' => [
                    'id' => $candidato->id,
                    'email' => $candidato->email,
                    'tipo' => 'estudiante',
                    'nombres' => $nombres,
                    'apellidos' => $apellidos,
                    'nombre_completo' => trim("{$nombres} {$apellidos}"),
                    'cedula' => $est?->cedula,
                    'codigo' => $est?->codigo,
                    'telefono' => $est?->telefono,
                    'ciudad' => $est?->ciudad,
                    'programa' => $est?->programa,
                    'semestre' => $est?->semestre,
                    'promedio' => $est?->promedio,
                    'apto_practicas' => (bool) ($est?->apto_practicas ?? false),
                    'titulo' => null,
                    'experiencia' => null,
                    'cv_path' => $est?->cv_path,
                ],
            ]);
        }

        $egr = $candidato->egresado;
        $nombres = $egr?->nombres ?? $candidato->nombres ?? '';
        $apellidos = $egr?->apellidos ?? $candidato->apellidos ?? '';

        return response()->json([
            'ok' => true,
            'profile' => [
                'id' => $candidato->id,
                'email' => $candidato->email,
                'tipo' => 'egresado',
                'nombres' => $nombres,
                'apellidos' => $apellidos,
                'nombre_completo' => trim("{$nombres} {$apellidos}"),
                'cedula' => $egr?->cedula,
                'codigo' => $egr?->codigo,
                'telefono' => $egr?->telefono,
                'ciudad' => $egr?->ciudad,
                'programa' => $egr?->programa,
                'semestre' => null,
                'promedio' => null,
                'apto_practicas' => null,
                'titulo' => $egr?->titulo,
                'experiencia' => $egr?->experiencia,
                'cv_path' => $egr?->cv_path,
            ],
        ]);
    }

    public function empresasUsuario(): JsonResponse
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
            ->get();

        $grouped = [];

        foreach ($postulaciones as $p) {
            $vacante = $p->vacante;
            $empresa = $vacante?->empresa;
            $empUser = $empresa?->usuario;

            if ($vacante === null || $empresa === null || $empUser === null) {
                continue;
            }

            $key = "{$empresa->id}:{$vacante->id}";
            if (! isset($grouped[$key])) {
                $grouped[$key] = [
                    'empresa_id' => $empresa->id,
                    'empresa_user_id' => $empUser->id,
                    'empresa_nombre' => $empresa->razon ?: $empresa->contacto ?: explode('@', $empUser->email)[0],
                    'vacante_id' => $vacante->id,
                    'vacante_titulo' => $vacante->titulo,
                    'total_postulaciones' => 0,
                    'ultima_postulacion' => $p->created_at?->format('Y-m-d H:i:s'),
                ];
            }
            $grouped[$key]['total_postulaciones']++;
        }

        return response()->json([
            'ok' => true,
            'empresas' => array_values($grouped),
        ]);
    }

    public function downloadCv(Request $request, ?int $usuarioId = null): StreamedResponse|JsonResponse
    {
        /** @var Usuario|null $viewer */
        $viewer = Auth::user();

        if ($viewer === null) {
            return response()->json([
                'ok' => false,
                'msg' => 'No autenticado',
            ], 401);
        }

        $targetId = $usuarioId ?? (int) $request->query('usuario_id', $viewer->id);
        if ($targetId <= 0) {
            return response()->json([
                'ok' => false,
                'msg' => 'ID de usuario inválido',
            ], 400);
        }

        $targetUser = Usuario::with(['estudiante', 'egresado'])->find($targetId);
        if ($targetUser === null || ! in_array($targetUser->tipo, ['estudiante', 'egresado'], true)) {
            return response()->json([
                'ok' => false,
                'msg' => 'Usuario no encontrado',
            ], 404);
        }

        $isOwner = $viewer->id === $targetUser->id;
        $isAuthorizedCompany = false;

        if (! $isOwner && $viewer->tipo === 'empresa' && $viewer->empresa !== null) {
            $isAuthorizedCompany = Postulacion::where('usuario_id', $targetUser->id)
                ->whereHas('vacante', function ($q) use ($viewer): void {
                    $q->where('empresa_id', $viewer->empresa->id);
                })
                ->exists();
        }

        if (! $isOwner && ! $isAuthorizedCompany) {
            return response()->json([
                'ok' => false,
                'msg' => 'No tienes permiso para acceder a esta hoja de vida',
            ], 403);
        }

        $cvPath = $targetUser->tipo === 'estudiante'
            ? $targetUser->estudiante?->cv_path
            : $targetUser->egresado?->cv_path;

        if (! $cvPath || ! str_starts_with($cvPath, 'cvs/')) {
            return response()->json([
                'ok' => false,
                'msg' => 'Hoja de vida no disponible',
            ], 404);
        }

        if (Storage::disk('local')->exists($cvPath)) {
            return Storage::disk('local')->download($cvPath, "CV_{$targetUser->id}.pdf", [
                'Content-Type' => 'application/pdf',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        $archivoDb = CvArchivo::where('usuario_id', $targetUser->id)->first();
        $decoded = $archivoDb !== null ? base64_decode($archivoDb->contenido_base64, true) : false;

        if ($decoded === false || $decoded === '') {
            return response()->json([
                'ok' => false,
                'msg' => 'Hoja de vida no disponible',
            ], 404);
        }

        return response()->streamDownload(
            static function () use ($decoded): void {
                echo $decoded;
            },
            "CV_{$targetUser->id}.pdf",
            [
                'Content-Type' => 'application/pdf',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }

    public function empresasAliadas(): JsonResponse
    {
        $empresas = Cache::remember('uniempleo:empresas-aliadas', 60, static function (): array {
            return Empresa::withCount(['vacantes as vacantes_activas' => function ($q): void {
                $q->where('activa', true);
            }])
                ->get()
                ->filter(fn (Empresa $e): bool => ($e->vacantes_activas ?? 0) > 0)
                ->sortByDesc('vacantes_activas')
                ->values()
                ->map(fn (Empresa $e): array => [
                    'empresa_id' => $e->id,
                    'empresa_nombre' => $e->razon,
                    'empresa_sector' => $e->sector ?: 'Sector sin definir',
                    'vacantes_activas' => $e->vacantes_activas ?? 0,
                ])
                ->all();
        });

        return response()->json([
            'ok' => true,
            'empresas' => $empresas,
        ]);
    }

    /**
     * @return list<array{month: string, label: string, count: int}>
     */
    private function buildPostulacionesPorMesForUser(int $userId): array
    {
        $sixMonthsStart = Carbon::now()->startOfMonth()->subMonths(5);
        $timestamps = Postulacion::where('usuario_id', $userId)
            ->where('created_at', '>=', $sixMonthsStart)
            ->pluck('created_at');

        $countsByMonth = [];
        foreach ($timestamps as $ts) {
            if ($ts !== null) {
                $key = Carbon::parse($ts)->format('Y-m');
                $countsByMonth[$key] = ($countsByMonth[$key] ?? 0) + 1;
            }
        }

        $result = [];
        for ($i = 5; $i >= 0; $i--) {
            $monthStart = Carbon::now()->startOfMonth()->subMonths($i);
            $key = $monthStart->format('Y-m');

            $result[] = [
                'month' => $key,
                'label' => self::MONTH_NAMES[(int) $monthStart->format('n')] ?? $monthStart->format('M'),
                'count' => $countsByMonth[$key] ?? 0,
            ];
        }

        return $result;
    }

    private function resolveUserFullName(Usuario $u): string
    {
        if ($u->tipo === 'estudiante' && $u->estudiante !== null) {
            $name = trim("{$u->estudiante->nombres} {$u->estudiante->apellidos}");
            if ($name !== '') {
                return $name;
            }
        }

        if ($u->tipo === 'egresado' && $u->egresado !== null) {
            $name = trim("{$u->egresado->nombres} {$u->egresado->apellidos}");
            if ($name !== '') {
                return $name;
            }
        }

        $name = trim("{$u->nombres} {$u->apellidos}");

        return $name !== '' ? $name : (explode('@', $u->email)[0] ?: 'Candidato');
    }

    private function calculateQuickMatch(Usuario $u, ?Vacante $v): int
    {
        if ($v === null) {
            return 80;
        }

        $score = 75;
        $programa = '';
        $ciudad = '';

        if ($u->tipo === 'estudiante' && $u->estudiante !== null) {
            $programa = mb_strtolower((string) $u->estudiante->programa);
            $ciudad = mb_strtolower((string) $u->estudiante->ciudad);
        } elseif ($u->tipo === 'egresado' && $u->egresado !== null) {
            $programa = mb_strtolower((string) $u->egresado->programa);
            $ciudad = mb_strtolower((string) $u->egresado->ciudad);
        }

        if ($programa !== '' && str_contains(mb_strtolower((string) $v->titulo.' '.(string) $v->area), $programa)) {
            $score += 12;
        }

        if ($ciudad !== '' && $ciudad === mb_strtolower((string) $v->ciudad)) {
            $score += 8;
        }

        return min(98, $score);
    }
}
