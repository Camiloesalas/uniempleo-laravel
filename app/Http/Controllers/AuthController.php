<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Models\CvArchivo;
use App\Models\Egresado;
use App\Models\Empresa;
use App\Models\Estudiante;
use App\Models\Usuario;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    /**
     * Precomputed bcrypt hash used for constant-time comparison when a user is not found,
     * preventing user enumeration via response timing attacks.
     */
    private const DUMMY_BCRYPT_HASH = '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';

    private const LOGIN_MAX_ATTEMPTS = 5;

    private const LOGIN_IP_MAX_ATTEMPTS = 15;

    private const LOGIN_LOCKOUT_SECONDS = 900;

    public function login(LoginRequest $request): JsonResponse
    {
        $identificador = trim((string) $request->input('email', ''));
        $password = (string) $request->input('password', '');
        $tipo = Str::lower(trim((string) ($request->input('tipo') ?: 'estudiante')));

        $normalizedId = Str::lower($identificador);
        $ip = (string) $request->ip();

        $keyAccount = "login:{$ip}:{$normalizedId}";
        $keyIp = "login-ip:{$ip}";

        if (RateLimiter::tooManyAttempts($keyAccount, self::LOGIN_MAX_ATTEMPTS) || RateLimiter::tooManyAttempts($keyIp, self::LOGIN_IP_MAX_ATTEMPTS)) {
            $seconds = max(
                RateLimiter::availableIn($keyAccount),
                RateLimiter::availableIn($keyIp)
            );
            $minutos = (int) max(1, ceil($seconds / 60));

            return response()->json([
                'ok' => false,
                'msg' => "Demasiados intentos fallidos. Espera {$minutos} minuto(s) antes de volver a intentarlo.",
            ], 429);
        }

        $usuario = $this->buscarUsuario($identificador, $tipo);

        $hashToVerify = $usuario !== null ? $usuario->password_hash : self::DUMMY_BCRYPT_HASH;
        $passwordValid = Hash::check($password, $hashToVerify);

        if ($usuario === null || ! $passwordValid) {
            RateLimiter::hit($keyAccount, self::LOGIN_LOCKOUT_SECONDS);
            RateLimiter::hit($keyIp, self::LOGIN_LOCKOUT_SECONDS);
            $restantes = max(0, self::LOGIN_MAX_ATTEMPTS - RateLimiter::attempts($keyAccount));

            return response()->json([
                'ok' => false,
                'msg' => "Credenciales incorrectas. Te quedan {$restantes} intento(s).",
            ], 401);
        }

        if (! $usuario->activo) {
            RateLimiter::hit($keyAccount, self::LOGIN_LOCKOUT_SECONDS);
            RateLimiter::hit($keyIp, self::LOGIN_LOCKOUT_SECONDS);

            return response()->json([
                'ok' => false,
                'msg' => 'Tu cuenta aún no ha sido activada. Si eres empresa, espera la aprobación del administrador.',
            ], 403);
        }

        RateLimiter::clear($keyAccount);

        $remember = in_array((string) $request->input('remember', '0'), ['1', 'true', 'on'], true);

        Auth::login($usuario, $remember);
        $request->session()->regenerate();
        $request->session()->put([
            'user_id' => $usuario->id,
            'user_tipo' => $usuario->tipo,
            'user_email' => $usuario->email,
        ]);

        return response()->json([
            'ok' => true,
            'redirect' => $this->getRedirect($usuario->tipo),
        ]);
    }

    public function logout(Request $request): JsonResponse|RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'ok' => true,
                'redirect' => '/uniempleo-login.html',
            ]);
        }

        return redirect('/uniempleo-login.html');
    }

    public function registro(Request $request): JsonResponse|RedirectResponse
    {
        $tipo = Str::lower(trim((string) $request->input('tipo', '')));

        if (! in_array($tipo, ['estudiante', 'egresado', 'empresa'], true)) {
            return $this->registroError($request, 'Tipo de cuenta inválido.', 422);
        }

        $password = (string) $request->input('password', '');
        $passwordValidator = Validator::make(
            ['password' => $password],
            ['password' => ['required', 'string', 'max:255', Password::min(8)->mixedCase()->numbers()]],
            [
                'password.min' => 'La contraseña debe tener al menos 8 caracteres.',
                'password.*' => 'La contraseña debe tener al menos 8 caracteres, incluyendo mayúscula, minúscula y número.',
            ]
        );

        if ($passwordValidator->fails()) {
            return $this->registroError($request, $passwordValidator->errors()->first(), 422);
        }

        if ($request->hasFile('cv')) {
            $cvValidator = Validator::make($request->all(), [
                'cv' => ['file', 'mimes:pdf', 'mimetypes:application/pdf', 'max:5120'],
            ], [
                'cv.mimes' => 'El archivo CV debe ser un documento PDF válido.',
                'cv.mimetypes' => 'El archivo CV debe ser un documento PDF válido.',
                'cv.max' => 'El archivo CV no debe superar los 5 MB.',
            ]);

            if ($cvValidator->fails()) {
                return $this->registroError($request, $cvValidator->errors()->first(), 422);
            }
        }

        $error = match ($tipo) {
            'estudiante' => $this->registerEstudiante($request, $password),
            'egresado' => $this->registerEgresado($request, $password),
            default => $this->registerEmpresa($request, $password),
        };

        if ($error !== null) {
            return $error;
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'ok' => true,
                'msg' => 'Cuenta registrada exitosamente.',
                'redirect' => '/uniempleo-login.html?registro=exitoso',
            ], 201);
        }

        return redirect('/uniempleo-login.html?registro=exitoso');
    }

    private function registerEstudiante(Request $request, string $password): JsonResponse|RedirectResponse|null
    {
        $nombres = trim((string) ($request->input('nombres_est') ?: $request->input('nombres', '')));
        $apellidos = trim((string) ($request->input('apellidos_est') ?: $request->input('apellidos', '')));
        $cedula = trim((string) ($request->input('cedula_est') ?: $request->input('cedula', '')));
        $codigo = trim((string) ($request->input('codigo_est') ?: $request->input('codigo', '')));
        $email = Str::lower(trim((string) ($request->input('email_est') ?: $request->input('email', ''))));
        $telefono = trim((string) ($request->input('telefono_est') ?: $request->input('telefono', '')));
        $programa = trim((string) ($request->input('programa_est') ?: $request->input('programa', '')));

        if ($nombres === '' || $apellidos === '' || $cedula === '' || $codigo === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->registroError($request, 'Por favor completa todos los campos requeridos del estudiante.', 422);
        }

        if (Usuario::whereRaw('LOWER(email) = ?', [$email])->exists()) {
            return $this->registroError($request, 'El correo electrónico ya está registrado.', 409);
        }

        if (Estudiante::where('codigo', $codigo)->orWhere('cedula', $cedula)->exists()) {
            return $this->registroError($request, 'El código estudiantil o la cédula ya están registrados.', 409);
        }

        $nombres = mb_substr($nombres, 0, 150);
        $apellidos = mb_substr($apellidos, 0, 150);
        $cedula = mb_substr($cedula, 0, 30);
        $codigo = mb_substr($codigo, 0, 50);
        $email = mb_substr($email, 0, 191);
        $telefono = mb_substr($telefono, 0, 30);
        $programa = mb_substr($programa, 0, 150);
        $cvFile = $request->file('cv');

        try {
            DB::transaction(function () use ($email, $nombres, $apellidos, $password, $cedula, $codigo, $telefono, $programa, $cvFile): void {
                $usuario = new Usuario([
                    'email' => $email,
                    'nombres' => $nombres,
                    'apellidos' => $apellidos,
                    'password_hash' => Hash::make($password),
                ]);
                $usuario->tipo = 'estudiante';
                $usuario->activo = true;
                $usuario->save();

                $cvPath = $cvFile !== null
                    ? CvArchivo::storeForUser($usuario->id, $cvFile)
                    : null;

                Estudiante::create([
                    'usuario_id' => $usuario->id,
                    'nombres' => $nombres,
                    'apellidos' => $apellidos,
                    'cedula' => $cedula,
                    'codigo' => $codigo,
                    'correo' => $email,
                    'telefono' => $telefono,
                    'programa' => $programa,
                    'cv_path' => $cvPath ?: null,
                ]);
            });
        } catch (UniqueConstraintViolationException) {
            return $this->registroError($request, 'El correo electrónico, código o cédula ya están registrados.', 409);
        }

        return null;
    }

    private function registerEgresado(Request $request, string $password): JsonResponse|RedirectResponse|null
    {
        $nombres = trim((string) $request->input('nombres', ''));
        $apellidos = trim((string) $request->input('apellidos', ''));
        $cedula = trim((string) $request->input('cedula', ''));
        $codigo = trim((string) $request->input('codigo', ''));
        $email = Str::lower(trim((string) $request->input('email', '')));
        $telefono = trim((string) $request->input('telefono', ''));
        $programa = trim((string) $request->input('programa', ''));

        if ($nombres === '' || $apellidos === '' || $cedula === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->registroError($request, 'Por favor completa todos los campos requeridos del egresado.', 422);
        }

        if (Usuario::whereRaw('LOWER(email) = ?', [$email])->exists()) {
            return $this->registroError($request, 'El correo electrónico ya está registrado.', 409);
        }

        if (Egresado::where('cedula', $cedula)->exists()) {
            return $this->registroError($request, 'La cédula ya está registrada.', 409);
        }

        $nombres = mb_substr($nombres, 0, 150);
        $apellidos = mb_substr($apellidos, 0, 150);
        $cedula = mb_substr($cedula, 0, 30);
        $codigo = mb_substr($codigo, 0, 50);
        $email = mb_substr($email, 0, 191);
        $telefono = mb_substr($telefono, 0, 30);
        $programa = mb_substr($programa, 0, 150);
        $cvFile = $request->file('cv');

        try {
            DB::transaction(function () use ($email, $nombres, $apellidos, $password, $cedula, $codigo, $telefono, $programa, $cvFile): void {
                $usuario = new Usuario([
                    'email' => $email,
                    'nombres' => $nombres,
                    'apellidos' => $apellidos,
                    'password_hash' => Hash::make($password),
                ]);
                $usuario->tipo = 'egresado';
                $usuario->activo = true;
                $usuario->save();

                $cvPath = $cvFile !== null
                    ? CvArchivo::storeForUser($usuario->id, $cvFile)
                    : null;

                Egresado::create([
                    'usuario_id' => $usuario->id,
                    'nombres' => $nombres,
                    'apellidos' => $apellidos,
                    'cedula' => $cedula,
                    'codigo' => $codigo !== '' ? $codigo : null,
                    'correo' => $email,
                    'telefono' => $telefono,
                    'programa' => $programa,
                    'cv_path' => $cvPath ?: null,
                ]);
            });
        } catch (UniqueConstraintViolationException) {
            return $this->registroError($request, 'El correo electrónico o la cédula ya están registrados.', 409);
        }

        return null;
    }

    private function registerEmpresa(Request $request, string $password): JsonResponse|RedirectResponse|null
    {
        $razon = trim((string) ($request->input('em_razon') ?: $request->input('razon', '')));
        $nit = trim((string) ($request->input('em_nit') ?: $request->input('nit', '')));
        $contacto = trim((string) ($request->input('em_contacto') ?: $request->input('contacto', '')));
        $cargo = trim((string) ($request->input('em_cargo') ?: $request->input('cargo', '')));
        $email = Str::lower(trim((string) ($request->input('em_email') ?: $request->input('email', ''))));
        $telefono = trim((string) ($request->input('em_telefono') ?: $request->input('telefono', '')));
        $sector = trim((string) ($request->input('em_sector') ?: $request->input('sector', '')));

        if ($razon === '' || $nit === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->registroError($request, 'Por favor completa todos los campos requeridos de la empresa.', 422);
        }

        if (Usuario::whereRaw('LOWER(email) = ?', [$email])->exists()) {
            return $this->registroError($request, 'El correo corporativo ya está registrado.', 409);
        }

        if (Empresa::where('nit', $nit)->exists()) {
            return $this->registroError($request, 'El NIT ya está registrado.', 409);
        }

        $razon = mb_substr($razon, 0, 200);
        $nit = mb_substr($nit, 0, 50);
        $contacto = mb_substr($contacto, 0, 150);
        $cargo = mb_substr($cargo, 0, 100);
        $email = mb_substr($email, 0, 191);
        $telefono = mb_substr($telefono, 0, 30);
        $sector = mb_substr($sector, 0, 100);

        try {
            DB::transaction(function () use ($email, $razon, $password, $nit, $contacto, $cargo, $telefono, $sector): void {
                $usuario = new Usuario([
                    'email' => $email,
                    'nombres' => mb_substr($razon, 0, 150),
                    'password_hash' => Hash::make($password),
                ]);
                $usuario->tipo = 'empresa';
                $usuario->activo = true;
                $usuario->save();

                Empresa::create([
                    'usuario_id' => $usuario->id,
                    'razon' => $razon,
                    'nit' => $nit,
                    'contacto' => $contacto,
                    'cargo' => $cargo,
                    'telefono' => $telefono,
                    'sector' => $sector,
                ]);
            });
        } catch (UniqueConstraintViolationException) {
            return $this->registroError($request, 'El correo corporativo o el NIT ya están registrados.', 409);
        }

        return null;
    }

    public function recuperar(Request $request): JsonResponse
    {
        $ip = (string) $request->ip();
        $rateKey = "recuperar:{$ip}";

        if (RateLimiter::tooManyAttempts($rateKey, 5)) {
            return response()->json([
                'ok' => false,
                'msg' => 'Demasiadas solicitudes de recuperación. Intenta más tarde.',
            ], 429);
        }

        RateLimiter::hit($rateKey, 900);

        $email = Str::lower(trim((string) $request->input('email', '')));
        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return response()->json([
                'ok' => false,
                'msg' => 'Ingresa un correo electrónico válido.',
            ], 422);
        }

        $usuario = Usuario::whereRaw('LOWER(email) = ?', [$email])->first();

        if ($usuario !== null) {
            $token = bin2hex(random_bytes(32));
            $usuario->reset_token = hash('sha256', $token);
            $usuario->reset_expira = now()->addMinutes(30);
            $usuario->save();

            $baseUrl = rtrim((string) config('app.url'), '/');
            $resetUrl = "{$baseUrl}/restablecer?token=".urlencode($token);
            Mail::raw(
                "Hola {$usuario->nombres},\n\nSolicitaste restablecer tu contraseña en Uniempleo.\nUsa el siguiente enlace (válido por 30 minutos):\n{$resetUrl}\n\nSi no solicitaste este cambio, ignora este correo.",
                function ($message) use ($usuario): void {
                    $message->to($usuario->email)
                        ->subject('Restablecer contraseña – Uniempleo');
                }
            );
        } else {
            // Constant-time work when user does not exist
            hash('sha256', bin2hex(random_bytes(32)));
        }

        return response()->json([
            'ok' => true,
            'msg' => 'Si el correo está registrado, recibirás un enlace para restablecer tu contraseña.',
        ]);
    }

    public function mostrarRestablecer(Request $request): Response
    {
        $rawToken = trim((string) $request->query('token', ''));
        $hashedToken = $rawToken !== '' ? hash('sha256', $rawToken) : '';

        $usuario = $rawToken !== ''
            ? Usuario::where('reset_token', $hashedToken)
                ->where('reset_expira', '>', now())
                ->first()
            : null;

        if ($usuario === null) {
            return response()->view('auth.restablecer-invalido', [], 400);
        }

        return response()->view('auth.restablecer', ['token' => $rawToken], 200);
    }

    public function cambiarPassword(Request $request): JsonResponse
    {
        $ip = (string) $request->ip();
        $rateKey = "cambiar-pass:{$ip}";

        if (RateLimiter::tooManyAttempts($rateKey, 5)) {
            return response()->json([
                'ok' => false,
                'msg' => 'Demasiados intentos. Intenta más tarde.',
            ], 429);
        }

        RateLimiter::hit($rateKey, 900);

        $rawToken = trim((string) $request->input('token', ''));
        $password = (string) $request->input('password', '');

        $passwordValidator = Validator::make(
            ['password' => $password],
            ['password' => ['required', 'string', 'max:255', Password::min(8)->mixedCase()->numbers()]],
            [
                'password.*' => 'La contraseña debe tener al menos 8 caracteres, incluyendo mayúscula, minúscula y número.',
            ]
        );

        if ($rawToken === '' || $passwordValidator->fails()) {
            return response()->json([
                'ok' => false,
                'msg' => $passwordValidator->errors()->first() ?: 'La contraseña debe tener al menos 8 caracteres.',
            ], 422);
        }

        $hashedToken = hash('sha256', $rawToken);

        $usuario = Usuario::where('reset_token', $hashedToken)
            ->where('reset_expira', '>', now())
            ->first();

        if ($usuario === null) {
            return response()->json([
                'ok' => false,
                'msg' => 'El enlace es inválido o ha expirado.',
            ], 400);
        }

        RateLimiter::clear($rateKey);

        $usuario->password_hash = Hash::make($password);
        $usuario->reset_token = null;
        $usuario->reset_expira = null;
        $usuario->setRememberToken(Str::random(60));
        $usuario->save();

        if (config('session.driver') === 'database') {
            DB::table((string) config('session.table', 'sessions'))
                ->where('user_id', $usuario->id)
                ->delete();
        }

        return response()->json([
            'ok' => true,
            'msg' => 'Contraseña actualizada exitosamente.',
        ]);
    }

    private function buscarUsuario(string $identificador, string $tipo): ?Usuario
    {
        if (str_contains($identificador, '@')) {
            $emailUser = Usuario::whereRaw('LOWER(email) = ?', [Str::lower($identificador)])->first();
            if ($emailUser !== null && $emailUser->tipo === 'admin') {
                return $emailUser;
            }

            return $emailUser !== null && $emailUser->tipo === $tipo ? $emailUser : null;
        }

        if ($tipo === 'estudiante') {
            $est = Estudiante::where('codigo', $identificador)->first();

            return $est?->usuario;
        }

        if ($tipo === 'egresado') {
            $egr = Egresado::where('cedula', $identificador)->first();

            return $egr?->usuario;
        }

        if ($tipo === 'empresa') {
            $emp = Empresa::where('nit', $identificador)->first();

            return $emp?->usuario;
        }

        return null;
    }

    private function getRedirect(string $tipo): string
    {
        return match ($tipo) {
            'estudiante' => '/VENTANAS/uniempleo-estudiante.html',
            'egresado' => '/VENTANAS/uniempleo-dashboard.html',
            'empresa' => '/VENTANAS/uniempleo-empresa-final.html',
            'admin' => '/admin/dashboard',
            default => '/uniempleo-login.html',
        };
    }

    private function registroError(Request $request, string $mensaje, int $status): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'ok' => false,
                'msg' => $mensaje,
            ], $status);
        }

        return redirect('/VENTANAS/uniempleo-registro.html?error='.urlencode($mensaje));
    }
}
