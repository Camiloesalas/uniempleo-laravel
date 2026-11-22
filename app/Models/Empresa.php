<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Empresa extends Model
{
    protected $table = 'empresas';

    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'usuario_id',
        'razon',
        'nit',
        'contacto',
        'cargo',
        'telefono',
        'ciudad',
        'sector',
        'tamanio',
        'num_empleados',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'num_empleados' => 'integer',
        ];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    public function vacantes(): HasMany
    {
        return $this->hasMany(Vacante::class, 'empresa_id');
    }

    public function vistasEmpresa(): HasMany
    {
        return $this->hasMany(VistaEmpresa::class, 'empresa_id');
    }
}
