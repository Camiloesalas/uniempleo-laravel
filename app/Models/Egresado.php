<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Egresado extends Model
{
    protected $table = 'egresados';

    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'usuario_id',
        'nombres',
        'apellidos',
        'cedula',
        'codigo',
        'correo',
        'telefono',
        'ciudad',
        'programa',
        'titulo',
        'experiencia',
        'anio_grado',
        'cv_path',
    ];

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }
}
