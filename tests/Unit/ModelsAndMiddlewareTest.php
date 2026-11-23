<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Http\Middleware\CheckRole;
use App\Http\Middleware\SecurityHeaders;
use App\Models\Estudiante;
use App\Models\Mensaje;
use App\Models\Usuario;
use App\Models\Vacante;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class ModelsAndMiddlewareTest extends TestCase
{
    public function test_usuario_model_casts_hides_secrets_and_blocks_mass_assignment(): void
    {
        $usuario = new Usuario([
            'email' => 'unit@unicolombo.edu.co',
            'nombres' => 'Ana',
            'apellidos' => 'Pérez',
            'password_hash' => Hash::make('Segura123!'),
            'tipo' => 'empresa',
            'activo' => false,
            'reset_token' => 'leaked',
            'remember_token' => 'forged',
        ]);

        $this->assertNull($usuario->tipo);
        $this->assertNull($usuario->reset_token);
        $this->assertNull($usuario->remember_token);
        $this->assertSame($usuario->password_hash, $usuario->getAuthPassword());

        $usuario->tipo = 'estudiante';
        $usuario->activo = true;
        $usuario->reset_token = 'hashed-token';
        $usuario->remember_token = 'remember-secret';

        $array = $usuario->toArray();
        $this->assertArrayNotHasKey('password_hash', $array);
        $this->assertArrayNotHasKey('remember_token', $array);
        $this->assertArrayNotHasKey('reset_token', $array);
        $this->assertArrayNotHasKey('reset_expira', $array);
        $this->assertTrue($usuario->activo);
    }

    public function test_domain_models_enforce_strict_boolean_and_integer_casts(): void
    {
        $vacante = new Vacante([
            'activa' => 1,
            'vista_count' => '42',
            'postulaciones_count' => '7',
        ]);

        $this->assertTrue($vacante->activa);
        $this->assertSame(42, $vacante->vista_count);
        $this->assertSame(7, $vacante->postulaciones_count);

        $estudiante = new Estudiante(['apto_practicas' => 0]);
        $this->assertFalse($estudiante->apto_practicas);

        $mensaje = new Mensaje(['leido' => 1]);
        $this->assertTrue($mensaje->leido);
    }

    public function test_security_headers_middleware_adds_required_defensive_headers(): void
    {
        $middleware = new SecurityHeaders();
        $request = Request::create('/test', 'GET');

        $response = $middleware->handle($request, fn (): Response => new Response('ok', 200));

        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
        $this->assertSame('DENY', $response->headers->get('X-Frame-Options'));
        $this->assertSame('strict-origin-when-cross-origin', $response->headers->get('Referrer-Policy'));
        $this->assertNotEmpty($response->headers->get('Content-Security-Policy'));
        $this->assertNotEmpty($response->headers->get('Permissions-Policy'));
    }

    public function test_check_role_middleware_rejects_unauthenticated_json_requests_with_401(): void
    {
        $middleware = new CheckRole();
        $request = Request::create('/api/empresa/perfil', 'GET', [], [], [], [
            'HTTP_ACCEPT' => 'application/json',
        ]);

        $response = $middleware->handle($request, fn (): Response => new Response('ok', 200), 'empresa');

        $this->assertSame(401, $response->getStatusCode());
    }
}

