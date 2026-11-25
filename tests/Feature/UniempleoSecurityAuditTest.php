<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Empresa;
use App\Models\Estudiante;
use App\Models\Postulacion;
use App\Models\Usuario;
use App\Models\Vacante;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UniempleoSecurityAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_role_middleware_blocks_cross_role_dashboard_access(): void
    {
        $student = $this->createUsuario('est1@unicolombo.edu.co', 'estudiante');
        $company = $this->createUsuario('emp1@empresa.com', 'empresa');

        $this->actingAs($student)->get('/estudiante/dashboard')->assertStatus(200);
        $this->actingAs($student)->get('/empresa/dashboard')->assertStatus(403);
        $this->actingAs($student)->get('/egresado/dashboard')->assertStatus(403);

        $this->actingAs($company)->get('/empresa/dashboard')->assertStatus(200);
        $this->actingAs($company)->get('/estudiante/dashboard')->assertStatus(403);
    }

    public function test_logout_and_clear_alertas_reject_get_requests(): void
    {
        $student = $this->createUsuario('est2@unicolombo.edu.co', 'estudiante');

        $this->actingAs($student)->get('/PHP/logout.php')->assertStatus(405);
        $this->actingAs($student)->get('/PHP/clear_alertas.php')->assertStatus(405);

        $this->actingAs($student)->postJson('/PHP/clear_alertas.php')->assertStatus(200)->assertJson(['ok' => true]);
        $this->actingAs($student)->postJson('/PHP/logout.php')->assertStatus(200)->assertJson(['ok' => true]);
    }

    public function test_messaging_blocks_get_send_and_unauthorized_recipients(): void
    {
        $student = $this->createUsuario('est3@unicolombo.edu.co', 'estudiante');
        $companyUser = $this->createUsuario('emp3@empresa.com', 'empresa');
        Empresa::create([
            'usuario_id' => $companyUser->id,
            'razon' => 'Empresa Sin Relacion SAS',
            'nit' => '900333444-1',
        ]);

        // GET cannot send messages (prevents CSRF)
        $this->actingAs($student)
            ->getJson("/PHP/mensajes.php?action=enviar&receptor_id={$companyUser->id}&contenido=Hola")
            ->assertStatus(405);

        // POST without prior application is blocked (prevents IDOR/spam)
        $this->actingAs($student)
            ->postJson('/PHP/mensajes.php', [
                'action' => 'enviar',
                'receptor_id' => $companyUser->id,
                'contenido' => 'Mensaje no autorizado',
            ])
            ->assertStatus(403);
    }

    public function test_cv_download_is_authorized_only_for_owner_and_applied_company(): void
    {
        Storage::fake('local');
        $cvPath = UploadedFile::fake()->create('cv.pdf', 50, 'application/pdf')->store('cvs', 'local');

        $student = $this->createUsuario('est4@unicolombo.edu.co', 'estudiante');
        Estudiante::create([
            'usuario_id' => $student->id,
            'nombres' => 'Ana',
            'apellidos' => 'Ruiz',
            'cedula' => '1047000111',
            'codigo' => '20240001',
            'cv_path' => $cvPath,
        ]);

        $companyAUser = $this->createUsuario('empA@empresa.com', 'empresa');
        $companyA = Empresa::create([
            'usuario_id' => $companyAUser->id,
            'razon' => 'Empresa A',
            'nit' => '900111000-1',
        ]);

        $companyBUser = $this->createUsuario('empB@empresa.com', 'empresa');
        Empresa::create([
            'usuario_id' => $companyBUser->id,
            'razon' => 'Empresa B',
            'nit' => '900222000-2',
        ]);

        $vacante = Vacante::create([
            'empresa_id' => $companyA->id,
            'titulo' => 'Practicante PHP',
            'descripcion' => 'Vacante de prueba',
            'activa' => true,
            'estado' => 'activa',
        ]);

        Postulacion::create([
            'vacante_id' => $vacante->id,
            'usuario_id' => $student->id,
            'estado' => 'enviada',
            'created_at' => now(),
        ]);

        // Owner can download
        $this->actingAs($student)->get("/api/cv/{$student->id}")->assertStatus(200);
        // Company A (student applied) can download
        $this->actingAs($companyAUser)->get("/api/cv/{$student->id}")->assertStatus(200);
        // Company B (no application) is forbidden
        $this->actingAs($companyBUser)->get("/api/cv/{$student->id}")->assertStatus(403);
    }

    public function test_password_recovery_sends_email_and_rejects_raw_token_fallback(): void
    {
        Mail::fake();

        $user = $this->createUsuario('recover@unicolombo.edu.co', 'estudiante');

        $this->postJson('/recuperar', ['email' => 'recover@unicolombo.edu.co'])
            ->assertStatus(200)
            ->assertJson(['ok' => true]);

        $user->refresh();
        $this->assertNotNull($user->reset_token);

        // Sending the DB hash directly as token must fail (no plaintext fallback)
        $this->postJson('/cambiar', [
            'token' => $user->reset_token,
            'password' => 'NuevaClave123',
        ])->assertStatus(400);
    }

    public function test_security_headers_include_csp_and_permissions_policy(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertHeader('Content-Security-Policy');
        $response->assertHeader('Permissions-Policy');
    }

    public function test_cv_download_survives_ephemeral_disk_wipe_via_database_fallback(): void
    {
        Storage::fake('local');

        $student = $this->createUsuario('serverless@unicolombo.edu.co', 'estudiante');
        Estudiante::create([
            'usuario_id' => $student->id,
            'nombres' => 'Camilo',
            'apellidos' => 'Serverless',
            'cedula' => '1199887766',
            'codigo' => '20269999',
        ]);

        $pdfBytes = "%PDF-1.4\n1 0 obj <<>> endobj\ntrailer <<>>\n%%EOF";
        $pdfFile = UploadedFile::fake()->createWithContent('mi_cv.pdf', $pdfBytes);

        $this->actingAs($student)->post('/PHP/update_student_profile.php', [
            'nombres' => 'Camilo',
            'apellidos' => 'Serverless',
            'cedula' => '1199887766',
            'codigo' => '20269999',
            'cv' => $pdfFile,
        ])->assertStatus(200);

        // Simulate Vercel cold-start wiping /tmp local disk completely
        Storage::fake('local');

        $download = $this->actingAs($student)->get("/api/cv/{$student->id}");
        $download->assertStatus(200);
        $download->assertHeader('Content-Type', 'application/pdf');
        $this->assertSame($pdfBytes, $download->streamedContent());
    }

    public function test_company_can_pause_and_reactivate_vacancy(): void
    {
        $empUser = $this->createUsuario('emp-pause@empresa.com', 'empresa');
        $empresa = Empresa::create([
            'usuario_id' => $empUser->id,
            'razon' => 'Empresa Pause SAS',
            'nit' => '900888777-1',
        ]);
        $vacante = Vacante::create([
            'empresa_id' => $empresa->id,
            'titulo' => 'Backend Laravel',
            'descripcion' => 'Desarrollo backend',
            'activa' => true,
            'estado' => 'activa',
        ]);

        $this->actingAs($empUser)
            ->postJson('/PHP/toggle_vacante.php', ['id' => $vacante->id])
            ->assertStatus(200)
            ->assertJson(['ok' => true, 'activa' => false, 'estado' => 'pausada']);

        $this->assertFalse($vacante->fresh()->activa);

        $this->actingAs($empUser)
            ->postJson('/PHP/toggle_vacante.php', ['id' => $vacante->id])
            ->assertStatus(200)
            ->assertJson(['ok' => true, 'activa' => true, 'estado' => 'activa']);

        $this->assertTrue($vacante->fresh()->activa);
    }

    public function test_admin_panel_and_moderation_are_restricted_to_admin_role(): void
    {
        $admin = $this->createUsuario('admin@unicolombo.edu.co', 'admin');
        $student = $this->createUsuario('est-mod@unicolombo.edu.co', 'estudiante');

        $this->actingAs($student)->get('/admin/dashboard')->assertStatus(403);
        $this->actingAs($student)->getJson('/api/admin/overview')->assertStatus(403);

        $this->actingAs($admin)->get('/admin/dashboard')->assertStatus(200);
        $this->actingAs($admin)->getJson('/api/admin/overview')
            ->assertStatus(200)
            ->assertJsonPath('ok', true);

        $this->actingAs($admin)
            ->postJson('/api/admin/usuarios/toggle', ['id' => $student->id])
            ->assertStatus(200)
            ->assertJson(['ok' => true, 'activo' => false]);

        $this->assertFalse($student->fresh()->activo);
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
