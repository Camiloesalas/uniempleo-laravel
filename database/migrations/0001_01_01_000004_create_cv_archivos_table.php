<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('cv_archivos')) {
            Schema::create('cv_archivos', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('usuario_id')->unique()->constrained('usuarios')->cascadeOnDelete();
                $table->string('nombre_original', 191)->nullable();
                $table->string('mime_type', 80)->default('application/pdf');
                $table->longText('contenido_base64');
                $table->dateTime('updated_at')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('cv_archivos');
    }
};
