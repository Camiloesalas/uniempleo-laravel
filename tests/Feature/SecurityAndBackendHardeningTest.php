<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Empresa;
use App\Models\Estudiante;
use App\Models\Postulacion;
use App\Models\Usuario;
use App\Models\Vacante;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SecurityAndBackendHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_recovery_prevents_host_header_poisoning(): void
    {
        config(['app.url' => 'https://uniempleo-laravel-iota.vercel.app']);

        $capturedBody = '';
        Mail::shouldReceive('raw')
            ->once()
            ->withArgs(function (string $body) use (&$capturedBody): bool {
                $capturedBody = $body;

                return true;
            });

        $this->createUsuario('victim@unicolombo.edu.co', 'estudiante');

        $this->withHeaders([
            'Host' => 'evil.attacker.test',
            'X-Forwarded-Host' => 'evil.attacker.test',
        ])->postJson('/recuperar', [
            'email' => 'victim@unicolombo.edu.co',
        ])->assertStatus(200)->assertJson(['ok' => true]);

        $this->assertStringContainsString('https://uniempleo-laravel-iota.vercel.app/restablecer?token=', $capturedBody);
        $this->assertStringNotContainsString('evil.attacker.test', $capturedBody);
    }

    public function test_public_vacancy_endpoints_do_not_leak_company_login_email_or_inactive_vacancies(): void
    {
        $companyUser = $this->createUsuario('privado-rrhh@empresa.com', 'empresa');
        $company = Empresa::create([
            'usuario_id' => $companyUser->id,
            'razon' => 'Tech Secure SAS',
            'nit' => '900123456-1',
            'contacto' => 'Ana RRHH',
        ]);

        $activeVacancy = Vacante::create([
            'empresa_id' => $company->id,
            'titulo' => 'Backend Laravel',
            'descripcion' => 'Vacante activa',
            'activa' => true,
            'estado' => 'activa',
            'vista_count' => 0,
        ]);

        $inactiveVacancy = Vacante::create([
            'empresa_id' => $company->id,
            'titulo' => 'Vacante Interna Cerrada',
            'descripcion' => 'No debe verse públicamente',
            'activa' => false,
            'estado' => 'cerrada',
            'vista_count' => 0,
        ]);

        $listRes = $this->getJson('/api/vacantes')->assertStatus(200);
        $listRes->assertJsonCount(1, 'vacantes');
        $this->assertArrayNotHasKey('usuario_email', $listRes->json('vacantes.0'));

        $showRes = $this->getJson("/api/vacantes/{$activeVacancy->id}")->assertStatus(200);
        $this->assertArrayNotHasKey('usuario_email', $showRes->json('vacante'));

        // Public users cannot view or inflate views on inactive vacancies
        $this->getJson("/api/vacantes/{$inactiveVacancy->id}?register_view=1")->assertStatus(404);
        $this->assertSame(0, $inactiveVacancy->fresh()->vista_count);

        // Owning company can still inspect its own inactive vacancy
        $this->actingAs($companyUser)
            ->getJson("/api/vacantes/{$inactiveVacancy->id}")
            ->assertStatus(200)
            ->assertJsonPath('vacante.id', $inactiveVacancy->id);
    }

    public function test_deactivated_user_is_blocked_immediately_by_role_middleware(): void
    {
        $student = $this->createUsuario('blocked@unicolombo.edu.co', 'estudiante');
        $student->activo = false;
        $student->save();

        $this->actingAs($student)
            ->getJson('/estudiante/dashboard')
            ->assertStatus(403)
            ->assertJson(['ok' => false]);

        $this->assertGuest();
    }

    public function test_password_reset_rotates_remember_token_and_prevents_replay(): void
    {
        $user = $this->createUsuario('reset@unicolombo.edu.co', 'estudiante');
        $rawToken = bin2hex(random_bytes(32));
        $user->reset_token = hash('sha256', $rawToken);
        $user->reset_expira = now()->addMinutes(20);
        $user->remember_token = 'old-remember-token';
        $user->save();

        $this->postJson('/cambiar', [
            'token' => $rawToken,
            'password' => 'NuevaSegura99!',
        ])->assertStatus(200)->assertJson(['ok' => true]);

        $user->refresh();
        $this->assertNull($user->reset_token);
        $this->assertNull($user->reset_expira);
        $this->assertNotSame('old-remember-token', $user->remember_token);
        $this->assertTrue(Hash::check('NuevaSegura99!', $user->password_hash));

        // Token replay must fail
        $this->postJson('/cambiar', [
            'token' => $rawToken,
            'password' => 'OtraClave99!',
        ])->assertStatus(400);
    }

    public function test_email_registration_and_login_are_case_insensitive_for_postgresql(): void
    {
        $this->postJson('/registro', [
            'tipo' => 'empresa',
            'em_razon' => 'Empresa Caso SAS',
            'em_nit' => '901222333-4',
            'em_email' => 'Admin@EmpresaCaso.COM',
            'password' => 'Empresa123!',
        ])->assertStatus(201);

        // Duplicate with different casing must return 409
        $this->postJson('/registro', [
            'tipo' => 'empresa',
            'em_razon' => 'Otra Empresa SAS',
            'em_nit' => '901222333-5',
            'em_email' => 'admin@empresacaso.com',
            'password' => 'Empresa123!',
        ])->assertStatus(409);

        // Login with mixed casing succeeds
        $this->postJson('/login', [
            'email' => 'ADMIN@EMPRESACASO.com',
            'password' => 'Empresa123!',
            'tipo' => 'empresa',
        ])->assertStatus(200)->assertJson(['ok' => true]);
    }

    public function test_unauthorized_user_cannot_load_message_thread_idor(): void
    {
        $student = $this->createUsuario('est-idor@unicolombo.edu.co', 'estudiante');
        $companyUser = $this->createUsuario('emp-idor@empresa.com', 'empresa');
        Empresa::create([
            'usuario_id' => $companyUser->id,
            'razon' => 'Empresa Privada SAS',
            'nit' => '900777666-1',
        ]);

        $this->actingAs($student)
            ->getJson("/api/mensajes?action=cargar&receptor_id={$companyUser->id}")
            ->assertStatus(403)
            ->assertJson(['ok' => false]);
    }

    public function test_oversized_inputs_do_not_cause_postgresql_varchar_overflow_500(): void
    {
        $longCompanyName = str_repeat('A', 240);

        $this->postJson('/registro', [
            'tipo' => 'empresa',
            'em_razon' => $longCompanyName,
            'em_nit' => str_repeat('9', 80),
            'em_email' => 'long@empresa.com',
            'password' => 'Segura123!',
        ])->assertStatus(201);

        $companyUser = Usuario::where('email', 'long@empresa.com')->firstOrFail();
        $this->assertLessThanOrEqual(150, mb_strlen((string) $companyUser->nombres));
        $this->assertLessThanOrEqual(200, mb_strlen((string) $companyUser->empresa->razon));

        $this->actingAs($companyUser)->postJson('/api/empresa/vacantes', [
            'titulo' => str_repeat('T', 250),
            'descripcion' => 'Descripción válida',
            'area' => str_repeat('X', 150),
            'modalidad' => str_repeat('M', 90),
            'salario_min' => str_repeat('1', 80),
            'salario_max' => str_repeat('2', 80),
        ])->assertStatus(201);
    }

    public function test_sql_injection_payloads_on_login_are_neutralized(): void
    {
        $this->createUsuario('safe@unicolombo.edu.co', 'estudiante');

        foreach (["' OR '1'='1", "admin@test.com' --", "'; DROP TABLE usuarios; --"] as $payload) {
            $this->postJson('/login', [
                'email' => $payload,
                'password' => "' OR '1'='1",
                'tipo' => 'estudiante',
            ])->assertStatus(401)->assertJson(['ok' => false]);
        }

        $this->assertDatabaseHas('usuarios', ['email' => 'safe@unicolombo.edu.co']);
    }

    public function test_cv_download_blocks_path_traversal_outside_cvs_directory(): void
    {
        $student = $this->createUsuario('trav@unicolombo.edu.co', 'estudiante');
        Estudiante::create([
            'usuario_id' => $student->id,
            'nombres' => 'Test',
            'apellidos' => 'Traversal',
            'cedula' => '1099887766',
            'codigo' => '2025999',
            'cv_path' => '../../.env',
        ]);

        $this->actingAs($student)
            ->get("/api/cv/{$student->id}")
            ->assertStatus(404);
    }

    public function test_company_dashboard_escapes_xss_payloads_and_postular_blocks_status_tampering(): void
    {
        $companyUser = $this->createUsuario('xss-emp@empresa.com', 'empresa');
        $company = Empresa::create([
            'usuario_id' => $companyUser->id,
            'razon' => 'XSS Test SAS',
            'nit' => '900888777-1',
        ]);

        $vacante = Vacante::create([
            'empresa_id' => $company->id,
            'titulo' => 'Dev <script>alert(1)</script>',
            'descripcion' => 'Desc',
            'activa' => true,
            'estado' => 'activa',
        ]);

        $student = $this->createUsuario('xss-est@unicolombo.edu.co', 'estudiante');
        Estudiante::create([
            'usuario_id' => $student->id,
            'nombres' => '<img src=x onerror=alert(1)>',
            'apellidos' => 'Tester',
            'cedula' => '1047999111',
            'codigo' => '2025001',
        ]);

        // Attempt to tamper estado='aceptada' during application
        $this->actingAs($student)->postJson('/api/postulaciones', [
            'vacante_id' => $vacante->id,
            'estado' => 'aceptada',
            'mensaje' => 'Hola',
        ])->assertStatus(201);

        $postulacion = Postulacion::where('usuario_id', $student->id)->firstOrFail();
        $this->assertSame('enviada', $postulacion->estado);

        $dashboard = $this->actingAs($companyUser)
            ->getJson('/api/empresa/dashboard')
            ->assertStatus(200);

        $actividades = $dashboard->json('actividad_reciente');
        $this->assertIsArray($actividades);
        $joinedMensajes = implode(' ', array_column($actividades, 'mensaje'));
        $this->assertStringNotContainsString('<script>alert(1)</script>', $joinedMensajes);
        $this->assertStringNotContainsString('<img src=x onerror=alert(1)>', $joinedMensajes);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $joinedMensajes);
        $this->assertStringContainsString('&lt;img src=x onerror=alert(1)&gt;', $joinedMensajes);
    }

    private function createUsuario(string $email, string $tipo): Usuario
    {
        $user = new Usuario([
            'email' => $email,
            'nombres' => 'Test',
            'apellidos' => 'User',
            'password_hash' => Hash::make('Segura123!'),
        ]);
        $user->tipo = $tipo;
        $user->activo = true;
        $user->save();

        return $user;
    }
}

