<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Egresado;
use App\Models\Empresa;
use App\Models\Estudiante;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UniempleoMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_security_headers_are_present_on_responses(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('X-XSS-Protection', '1; mode=block');
    }

    public function test_protected_dashboards_redirect_unauthenticated_users(): void
    {
        $this->get('/VENTANAS/uniempleo-estudiante.html')->assertRedirect('/login');
        $this->get('/VENTANAS/uniempleo-dashboard.html')->assertRedirect('/login');
        $this->get('/VENTANAS/uniempleo-empresa-final.html')->assertRedirect('/login');
    }

    public function test_usuario_model_hides_sensitive_attributes_and_blocks_mass_assignment_escalation(): void
    {
        $usuario = new Usuario([
            'email' => 'test@unicolombo.edu.co',
            'nombres' => 'Juan',
            'apellidos' => 'Perez',
            'password_hash' => Hash::make('Secret123!'),
            'tipo' => 'empresa',
            'activo' => true,
            'reset_token' => 'secret-token',
        ]);

        // 'tipo', 'activo', and 'reset_token' must not be mass-assigned
        $this->assertNull($usuario->tipo);
        $this->assertNull($usuario->reset_token);

        $usuario->tipo = 'estudiante';
        $usuario->activo = true;
        $usuario->reset_token = 'secret-token';
        $usuario->save();

        $serialized = $usuario->toArray();
        $this->assertArrayNotHasKey('password_hash', $serialized);
        $this->assertArrayNotHasKey('reset_token', $serialized);
        $this->assertArrayNotHasKey('reset_expira', $serialized);
    }

    public function test_student_can_register_and_login_by_codigo_with_session_regeneration(): void
    {
        Storage::fake('local');

        $pdfFile = UploadedFile::fake()->create('hoja_de_vida.pdf', 120, 'application/pdf');

        $regResponse = $this->postJson('/PHP/registro.php', [
            'tipo' => 'estudiante',
            'nombres_est' => 'Camila',
            'apellidos_est' => 'Gómez',
            'cedula_est' => '1047999888',
            'codigo_est' => '202310055',
            'email_est' => 'camila@unicolombo.edu.co',
            'telefono_est' => '3001112233',
            'programa_est' => 'Ingeniería de Sistemas',
            'password' => 'Segura123!',
            'cv' => $pdfFile,
        ]);

        $regResponse->assertStatus(201)->assertJson(['ok' => true]);

        $this->assertDatabaseHas('usuarios', [
            'email' => 'camila@unicolombo.edu.co',
            'tipo' => 'estudiante',
        ]);

        $loginResponse = $this->postJson('/login', [
            'email' => '202310055',
            'password' => 'Segura123!',
            'tipo' => 'estudiante',
        ]);

        $loginResponse->assertStatus(200)
            ->assertJson([
                'ok' => true,
                'redirect' => '/VENTANAS/uniempleo-estudiante.html',
            ]);

        $this->assertAuthenticated();
    }

    public function test_registration_rejects_non_pdf_file_upload(): void
    {
        Storage::fake('local');

        $maliciousFile = UploadedFile::fake()->create('shell.php', 10, 'application/x-php');

        $response = $this->postJson('/PHP/registro.php', [
            'tipo' => 'egresado',
            'nombres' => 'Andrés',
            'apellidos' => 'Torres',
            'cedula' => '1047111222',
            'codigo' => '201910011',
            'email' => 'andres@unicolombo.edu.co',
            'telefono' => '3002223344',
            'programa' => 'Ingeniería de Sistemas',
            'password' => 'Segura123!',
            'cv' => $maliciousFile,
        ]);

        $response->assertStatus(422)->assertJson(['ok' => false]);
        $this->assertDatabaseMissing('usuarios', ['email' => 'andres@unicolombo.edu.co']);
    }

    public function test_login_rate_limiting_blocks_after_five_failed_attempts(): void
    {
        $usuario = new Usuario([
            'email' => 'est@unicolombo.edu.co',
            'nombres' => 'Pedro',
            'apellidos' => 'Lara',
            'password_hash' => Hash::make('CorrectPass123!'),
        ]);
        $usuario->tipo = 'estudiante';
        $usuario->activo = true;
        $usuario->save();

        Estudiante::create([
            'usuario_id' => $usuario->id,
            'nombres' => 'Pedro',
            'apellidos' => 'Lara',
            'cedula' => '10001',
            'codigo' => '20210001',
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/login', [
                'email' => '20210001',
                'password' => 'WrongPass',
                'tipo' => 'estudiante',
            ])->assertStatus(401);
        }

        $this->postJson('/login', [
            'email' => '20210001',
            'password' => 'CorrectPass123!',
            'tipo' => 'estudiante',
        ])->assertStatus(429)->assertJson(['ok' => false]);
    }

    public function test_full_vacancy_application_idor_protection_and_messaging_workflow(): void
    {
        // Create Company A
        $userEmpA = new Usuario([
            'email' => 'rrhh@techcol.com',
            'nombres' => 'TechCol SAS',
            'password_hash' => Hash::make('Empresa123!'),
        ]);
        $userEmpA->tipo = 'empresa';
        $userEmpA->activo = true;
        $userEmpA->save();

        $empA = Empresa::create([
            'usuario_id' => $userEmpA->id,
            'razon' => 'TechCol SAS',
            'nit' => '900111222-1',
            'sector' => 'Tecnología',
            'ciudad' => 'Cartagena',
        ]);

        // Create Company B (to test IDOR protection)
        $userEmpB = new Usuario([
            'email' => 'rrhh@otraempresa.com',
            'nombres' => 'Otra Empresa SAS',
            'password_hash' => Hash::make('Empresa123!'),
        ]);
        $userEmpB->tipo = 'empresa';
        $userEmpB->activo = true;
        $userEmpB->save();

        Empresa::create([
            'usuario_id' => $userEmpB->id,
            'razon' => 'Otra Empresa SAS',
            'nit' => '900999888-2',
            'sector' => 'Comercio',
            'ciudad' => 'Barranquilla',
        ]);

        // Create Graduate user
        $userEgr = new Usuario([
            'email' => 'laura@unicolombo.edu.co',
            'nombres' => 'Laura',
            'apellidos' => 'Martínez',
            'password_hash' => Hash::make('Egresada123!'),
        ]);
        $userEgr->tipo = 'egresado';
        $userEgr->activo = true;
        $userEgr->save();

        Egresado::create([
            'usuario_id' => $userEgr->id,
            'nombres' => 'Laura',
            'apellidos' => 'Martínez',
            'cedula' => '1047555666',
            'codigo' => '2018555',
            'programa' => 'Ingeniería de Sistemas',
            'ciudad' => 'Cartagena',
        ]);

        // 1. Company A creates a vacancy
        $createRes = $this->actingAs($userEmpA)->postJson('/PHP/create_vacante.php', [
            'titulo' => 'Desarrollador Laravel Senior',
            'descripcion' => 'Desarrollo de plataformas web seguras con Laravel 12.',
            'area' => 'Tecnología',
            'ciudad' => 'Cartagena',
            'modalidad' => 'Híbrido',
            'tipo' => 'Término indefinido',
            'salario_min' => '4.500.000',
            'salario_max' => '6.000.000',
            'habilidades' => 'PHP,Laravel,MySQL',
        ]);

        $createRes->assertStatus(201)->assertJson(['ok' => true]);
        $vacanteId = (int) $createRes->json('id');

        // 2. Company B attempts to edit or delete Company A's vacancy (IDOR check -> 403)
        $this->actingAs($userEmpB)->postJson('/PHP/update_vacante.php', [
            'id' => $vacanteId,
            'titulo' => 'Hacked Title',
            'descripcion' => 'Hacked',
        ])->assertStatus(403);

        $this->actingAs($userEmpB)->postJson('/PHP/delete_vacante.php', [
            'id' => $vacanteId,
        ])->assertStatus(403);

        // 3. Company B attempts to view Graduate's profile when Graduate has not applied to Company B (IDOR check -> 403)
        $this->actingAs($userEmpB)
            ->getJson("/PHP/get_candidato_profile.php?id={$userEgr->id}&vacante_id={$vacanteId}")
            ->assertStatus(403);

        // 4. Graduate applies to Company A's vacancy
        $applyRes = $this->actingAs($userEgr)->postJson('/PHP/postular.php', [
            'vacante_id' => $vacanteId,
            'mensaje' => 'Me interesa mucho la vacante de Laravel.',
        ]);
        $applyRes->assertStatus(201)->assertJson(['ok' => true]);
        $postulacionId = (int) $applyRes->json('id');

        // Duplicate application must return 409
        $this->actingAs($userEgr)->postJson('/PHP/postular.php', [
            'vacante_id' => $vacanteId,
            'mensaje' => 'Segundo intento',
        ])->assertStatus(409);

        // 5. Company A can now view Graduate's candidate profile and update application status
        $this->actingAs($userEmpA)
            ->getJson("/PHP/get_candidato_profile.php?id={$userEgr->id}&vacante_id={$vacanteId}")
            ->assertStatus(200)
            ->assertJsonPath('profile.nombre_completo', 'Laura Martínez');

        $this->actingAs($userEmpA)->postJson('/PHP/update_postulacion.php', [
            'postulacion_id' => $postulacionId,
            'estado' => 'entrevista',
        ])->assertStatus(200)->assertJson([
            'ok' => true,
            'estado' => 'entrevista',
        ]);

        // 6. Detailed stats work on SQLite/MySQL without DATE_FORMAT errors
        $this->actingAs($userEmpA)
            ->getJson('/PHP/company_detailed_stats.php')
            ->assertStatus(200)
            ->assertJson(['ok' => true]);

        $this->actingAs($userEgr)
            ->getJson('/PHP/egresado_detailed_stats.php')
            ->assertStatus(200)
            ->assertJson(['ok' => true]);

        // 7. Messaging between Company A and Graduate
        $this->actingAs($userEmpA)->postJson('/PHP/mensajes.php', [
            'action' => 'enviar',
            'receptor_id' => $userEgr->id,
            'contenido' => 'Hola Laura, te esperamos en la entrevista mañana.',
        ])->assertStatus(200)->assertJson(['ok' => true]);

        $msgLoad = $this->actingAs($userEgr)
            ->getJson("/PHP/mensajes.php?action=cargar&receptor_id={$userEmpA->id}");

        $msgLoad->assertStatus(200)
            ->assertJson(['ok' => true, 'yo' => $userEgr->id])
            ->assertJsonCount(1, 'mensajes');
    }
}
