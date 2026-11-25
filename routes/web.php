<?php

declare(strict_types=1);

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AlertaController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\MensajeController;
use App\Http\Controllers\PerfilController;
use App\Http\Controllers\PostulacionController;
use App\Http\Controllers\VacanteController;
use Illuminate\Support\Facades\Route;

// ── Vistas Públicas (Login y Registro) ──
Route::get('/', fn () => view('auth.login'));
Route::get('/login', fn () => view('auth.login'))->name('login');
Route::get('/uniempleo-login.html', fn () => view('auth.login'));

Route::get('/registro', fn () => view('auth.registro'))->name('register');
Route::get('/VENTANAS/uniempleo-registro.html', fn () => view('auth.registro'));

// ── Vistas Protegidas (Dashboards por Rol) ──
Route::middleware(['auth', 'role:estudiante'])->group(function (): void {
    Route::get('/estudiante/dashboard', fn () => view('dashboards.estudiante'))->name('estudiante.dashboard');
    Route::get('/VENTANAS/uniempleo-estudiante.html', fn () => view('dashboards.estudiante'));
});

Route::middleware(['auth', 'role:egresado'])->group(function (): void {
    Route::get('/egresado/dashboard', fn () => view('dashboards.egresado'))->name('egresado.dashboard');
    Route::get('/VENTANAS/uniempleo-dashboard.html', fn () => view('dashboards.egresado'));
});

Route::middleware(['auth', 'role:empresa'])->group(function (): void {
    Route::get('/empresa/dashboard', fn () => view('dashboards.empresa'))->name('empresa.dashboard');
    Route::get('/VENTANAS/uniempleo-empresa-final.html', fn () => view('dashboards.empresa'));
});

Route::middleware(['auth', 'role:admin'])->group(function (): void {
    Route::get('/admin/dashboard', fn () => view('dashboards.admin'))->name('admin.dashboard');
    Route::get('/api/admin/overview', [AdminController::class, 'overview']);
    Route::post('/api/admin/usuarios/toggle', [AdminController::class, 'toggleUserStatus']);
    Route::post('/api/admin/vacantes/toggle', [AdminController::class, 'toggleVacanteStatus']);
    Route::post('/api/admin/vacantes/eliminar', [AdminController::class, 'deleteVacante']);
});

// ── Autenticación y Recuperación de Cuenta ──
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
Route::post('/PHP/logout.php', [AuthController::class, 'logout']);

Route::middleware('throttle:uniempleo-auth')->group(function (): void {
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/PHP/login.php', [AuthController::class, 'login']);

    Route::post('/registro', [AuthController::class, 'registro']);
    Route::post('/PHP/registro.php', [AuthController::class, 'registro']);

    Route::post('/recuperar', [AuthController::class, 'recuperar']);
    Route::post('/PHP/recuperar.php', [AuthController::class, 'recuperar']);

    Route::post('/cambiar', [AuthController::class, 'cambiarPassword']);
    Route::post('/PHP/cambiar.php', [AuthController::class, 'cambiarPassword']);
});

Route::get('/restablecer', [AuthController::class, 'mostrarRestablecer']);
Route::get('/PHP/restablecer.php', [AuthController::class, 'mostrarRestablecer']);

// ── Endpoints Públicos y Generales ──
Route::get('/api/stats', [PerfilController::class, 'globalStats']);
Route::get('/PHP/stats.php', [PerfilController::class, 'globalStats']);

Route::get('/api/vacantes', [VacanteController::class, 'publicIndex']);
Route::get('/PHP/public_vacantes.php', [VacanteController::class, 'publicIndex']);

Route::get('/api/vacantes/{id}', [VacanteController::class, 'show'])->whereNumber('id');
Route::get('/PHP/get_vacante.php', [VacanteController::class, 'show']);

Route::get('/api/empresas/{id}/public', [PerfilController::class, 'empresaPublic'])->whereNumber('id');
Route::get('/PHP/get_empresa_public.php', [PerfilController::class, 'empresaPublic']);

Route::get('/api/empresas-aliadas', [PerfilController::class, 'empresasAliadas']);
Route::get('/PHP/get_empresas_aliadas.php', [PerfilController::class, 'empresasAliadas']);

// ── Descarga Segura de CVs (Autenticado + Autorizado) ──
Route::middleware('auth')->group(function (): void {
    Route::get('/api/cv/{usuarioId}', [PerfilController::class, 'downloadCv'])->whereNumber('usuarioId');
    Route::get('/PHP/download_cv.php', [PerfilController::class, 'downloadCv']);
});

// ── Endpoints de Estudiante y Egresado ──
Route::get('/api/estudiante/perfil', [PerfilController::class, 'studentInfo']);
Route::get('/PHP/student_info.php', [PerfilController::class, 'studentInfo']);

Route::get('/api/estudiante/estadisticas', [PerfilController::class, 'studentDetailedStats']);
Route::get('/PHP/student_detailed_stats.php', [PerfilController::class, 'studentDetailedStats']);

Route::get('/api/egresado/perfil', [PerfilController::class, 'egresadoInfo']);
Route::get('/PHP/egresado_info.php', [PerfilController::class, 'egresadoInfo']);

Route::get('/api/egresado/estadisticas', [PerfilController::class, 'egresadoDetailedStats']);
Route::get('/PHP/egresado_detailed_stats.php', [PerfilController::class, 'egresadoDetailedStats']);

Route::get('/api/postulaciones', [PostulacionController::class, 'myPostulaciones']);
Route::get('/PHP/get_postulaciones.php', [PostulacionController::class, 'myPostulaciones']);

Route::get('/api/mis-empresas', [PerfilController::class, 'empresasUsuario']);
Route::get('/PHP/get_empresas.php', [PerfilController::class, 'empresasUsuario']);

// ── Endpoints de Empresa (Lectura) ──
Route::get('/api/empresa/perfil', [PerfilController::class, 'companyInfo']);
Route::get('/PHP/company_info.php', [PerfilController::class, 'companyInfo']);

Route::get('/api/empresa/stats', [PerfilController::class, 'companyStats']);
Route::get('/PHP/company_stats.php', [PerfilController::class, 'companyStats']);

Route::get('/api/empresa/estadisticas', [PerfilController::class, 'companyDetailedStats']);
Route::get('/PHP/company_detailed_stats.php', [PerfilController::class, 'companyDetailedStats']);

Route::get('/api/empresa/dashboard', [PerfilController::class, 'companyDashboardData']);
Route::get('/PHP/company_dashboard_data.php', [PerfilController::class, 'companyDashboardData']);

Route::get('/api/empresa/vacantes', [VacanteController::class, 'companyIndex']);
Route::get('/PHP/company_vacantes.php', [VacanteController::class, 'companyIndex']);

Route::get('/api/empresa/candidatos', [PostulacionController::class, 'companyCandidates']);
Route::get('/PHP/get_candidatos.php', [PostulacionController::class, 'companyCandidates']);

Route::get('/api/empresa/candidatos/perfil', [PerfilController::class, 'candidatoProfile']);
Route::get('/PHP/get_candidato_profile.php', [PerfilController::class, 'candidatoProfile']);

// ── Alertas y Mensajería (Lectura) ──
Route::get('/api/alertas', [AlertaController::class, 'index']);
Route::get('/PHP/get_alertas.php', [AlertaController::class, 'index']);

Route::get('/api/contactos', [MensajeController::class, 'contactos']);
Route::get('/PHP/contactos.php', [MensajeController::class, 'contactos']);

Route::get('/api/mensajes', [MensajeController::class, 'handle']);
Route::get('/PHP/mensajes.php', [MensajeController::class, 'handle']);

// ── Mutaciones con Rate Limiting ──
Route::middleware('throttle:uniempleo-mutations')->group(function (): void {
    Route::post('/api/estudiante/perfil', [PerfilController::class, 'updateStudentProfile']);
    Route::post('/PHP/update_student_profile.php', [PerfilController::class, 'updateStudentProfile']);

    Route::post('/api/egresado/perfil', [PerfilController::class, 'updateEgresadoProfile']);
    Route::post('/PHP/update_egresado_profile.php', [PerfilController::class, 'updateEgresadoProfile']);

    Route::post('/api/postulaciones', [PostulacionController::class, 'store']);
    Route::post('/PHP/postular.php', [PostulacionController::class, 'store']);

    Route::post('/api/empresa/perfil', [PerfilController::class, 'updateCompanyProfile']);
    Route::post('/PHP/update_company_profile.php', [PerfilController::class, 'updateCompanyProfile']);

    Route::post('/api/empresa/vacantes', [VacanteController::class, 'store']);
    Route::post('/PHP/create_vacante.php', [VacanteController::class, 'store']);

    Route::post('/api/empresa/vacantes/actualizar', [VacanteController::class, 'update']);
    Route::post('/PHP/update_vacante.php', [VacanteController::class, 'update']);

    Route::post('/api/empresa/vacantes/estado', [VacanteController::class, 'toggleStatus']);
    Route::post('/PHP/toggle_vacante.php', [VacanteController::class, 'toggleStatus']);

    Route::post('/api/empresa/vacantes/eliminar', [VacanteController::class, 'destroy']);
    Route::post('/PHP/delete_vacante.php', [VacanteController::class, 'destroy']);

    Route::post('/api/empresa/postulaciones/estado', [PostulacionController::class, 'updateStatus']);
    Route::post('/PHP/update_postulacion.php', [PostulacionController::class, 'updateStatus']);

    Route::post('/api/alertas/limpiar', [AlertaController::class, 'clear']);
    Route::post('/PHP/clear_alertas.php', [AlertaController::class, 'clear']);

    Route::post('/api/mensajes', [MensajeController::class, 'handle']);
    Route::post('/PHP/mensajes.php', [MensajeController::class, 'handle']);
});
