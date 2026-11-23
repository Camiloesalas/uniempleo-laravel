<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('usuarios')) {
            Schema::create('usuarios', function (Blueprint $table): void {
                $table->id();
                $table->string('tipo', 20)->index();
                $table->string('email', 191)->unique();
                $table->string('nombres', 150)->nullable();
                $table->string('apellidos', 150)->nullable();
                $table->string('password_hash', 255);
                $table->boolean('activo')->default(true)->index();
                $table->string('reset_token', 64)->nullable()->index();
                $table->dateTime('reset_expira')->nullable();
                $table->rememberToken();
            });
        }

        if (! Schema::hasTable('estudiantes')) {
            Schema::create('estudiantes', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('usuario_id')->unique()->constrained('usuarios')->cascadeOnDelete();
                $table->string('nombres', 150);
                $table->string('apellidos', 150);
                $table->string('cedula', 30)->index();
                $table->string('codigo', 50)->index();
                $table->string('correo', 191)->nullable();
                $table->string('telefono', 30)->nullable();
                $table->string('ciudad', 100)->nullable();
                $table->string('programa', 150)->nullable();
                $table->string('semestre', 30)->nullable();
                $table->string('promedio', 20)->nullable();
                $table->boolean('apto_practicas')->default(false);
                $table->string('cv_path', 255)->nullable();
            });
        }

        if (! Schema::hasTable('egresados')) {
            Schema::create('egresados', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('usuario_id')->unique()->constrained('usuarios')->cascadeOnDelete();
                $table->string('nombres', 150);
                $table->string('apellidos', 150);
                $table->string('cedula', 30)->index();
                $table->string('codigo', 50)->nullable()->index();
                $table->string('correo', 191)->nullable();
                $table->string('telefono', 30)->nullable();
                $table->string('ciudad', 100)->nullable();
                $table->string('programa', 150)->nullable();
                $table->string('titulo', 150)->nullable();
                $table->text('experiencia')->nullable();
                $table->string('anio_grado', 10)->nullable();
                $table->string('cv_path', 255)->nullable();
            });
        }

        if (! Schema::hasTable('empresas')) {
            Schema::create('empresas', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('usuario_id')->unique()->constrained('usuarios')->cascadeOnDelete();
                $table->string('razon', 200);
                $table->string('nit', 50)->index();
                $table->string('contacto', 150)->nullable();
                $table->string('cargo', 100)->nullable();
                $table->string('telefono', 30)->nullable();
                $table->string('ciudad', 100)->nullable();
                $table->string('sector', 100)->nullable();
                $table->string('tamanio', 50)->nullable();
                $table->integer('num_empleados')->nullable();
            });
        }

        if (! Schema::hasTable('vacantes')) {
            Schema::create('vacantes', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('empresa_id')->index()->constrained('empresas')->cascadeOnDelete();
                $table->string('titulo', 191);
                $table->text('descripcion');
                $table->string('area', 100)->nullable();
                $table->text('requisitos')->nullable();
                $table->string('ciudad', 100)->nullable();
                $table->string('tipo', 100)->nullable();
                $table->string('jornada', 100)->nullable();
                $table->string('educacion', 100)->nullable();
                $table->string('modalidad', 50)->default('Presencial');
                $table->string('salario', 100)->nullable();
                $table->string('salario_min', 50)->nullable();
                $table->string('salario_max', 50)->nullable();
                $table->text('habilidad')->nullable();
                $table->string('experiencia', 100)->nullable();
                $table->dateTime('fecha_pub')->useCurrent();
                $table->boolean('activa')->default(true)->index();
                $table->string('estado', 30)->default('activa')->index();
                $table->unsignedInteger('vista_count')->default(0);
                $table->unsignedInteger('postulaciones_count')->default(0);
            });
        }

        if (! Schema::hasTable('postulaciones')) {
            Schema::create('postulaciones', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('vacante_id')->index()->constrained('vacantes')->cascadeOnDelete();
                $table->foreignId('usuario_id')->index()->constrained('usuarios')->cascadeOnDelete();
                $table->text('mensaje')->nullable();
                $table->string('estado', 30)->default('enviada')->index();
                $table->dateTime('created_at')->useCurrent()->index();
                $table->unique(['vacante_id', 'usuario_id']);
            });
        }

        if (! Schema::hasTable('alertas')) {
            Schema::create('alertas', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('usuario_id')->index()->constrained('usuarios')->cascadeOnDelete();
                $table->string('tipo', 30)->default('info');
                $table->text('mensaje');
                $table->dateTime('created_at')->useCurrent();
            });
        }

        if (! Schema::hasTable('mensajes')) {
            Schema::create('mensajes', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('emisor_id')->index()->constrained('usuarios')->cascadeOnDelete();
                $table->foreignId('receptor_id')->index()->constrained('usuarios')->cascadeOnDelete();
                $table->text('contenido');
                $table->boolean('leido')->default(false);
                $table->dateTime('fecha')->useCurrent()->index();
            });
        }

        if (! Schema::hasTable('vistas_perfil')) {
            Schema::create('vistas_perfil', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('usuario_id')->index()->constrained('usuarios')->cascadeOnDelete();
                $table->foreignId('visto_por')->nullable()->constrained('usuarios')->nullOnDelete();
                $table->dateTime('created_at')->useCurrent();
            });
        }

        if (! Schema::hasTable('vistas_empresa')) {
            Schema::create('vistas_empresa', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('empresa_id')->index()->constrained('empresas')->cascadeOnDelete();
                $table->foreignId('visitante_id')->nullable()->constrained('usuarios')->nullOnDelete();
                $table->dateTime('created_at')->useCurrent();
            });
        }

        if (! Schema::hasTable('rate_limits')) {
            Schema::create('rate_limits', function (Blueprint $table): void {
                $table->id();
                $table->string('clave', 191)->unique();
                $table->unsignedInteger('intentos')->default(1);
                $table->dateTime('primer_intento');
                $table->dateTime('ultimo_intento');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rate_limits');
        Schema::dropIfExists('vistas_empresa');
        Schema::dropIfExists('vistas_perfil');
        Schema::dropIfExists('mensajes');
        Schema::dropIfExists('alertas');
        Schema::dropIfExists('postulaciones');
        Schema::dropIfExists('vacantes');
        Schema::dropIfExists('empresas');
        Schema::dropIfExists('egresados');
        Schema::dropIfExists('estudiantes');
        Schema::dropIfExists('usuarios');
    }
};
