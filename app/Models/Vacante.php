<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vacante extends Model
{
    protected $table = 'vacantes';

    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'empresa_id',
        'titulo',
        'descripcion',
        'area',
        'requisitos',
        'ciudad',
        'tipo',
        'jornada',
        'educacion',
        'modalidad',
        'salario',
        'salario_min',
        'salario_max',
        'habilidad',
        'experiencia',
        'fecha_pub',
        'activa',
        'estado',
        'vista_count',
        'postulaciones_count',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'activa' => 'boolean',
            'vista_count' => 'integer',
            'postulaciones_count' => 'integer',
            'fecha_pub' => 'datetime',
        ];
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class, 'empresa_id');
    }

    public function postulaciones(): HasMany
    {
        return $this->hasMany(Postulacion::class, 'vacante_id');
    }
}
