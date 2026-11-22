<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VistaEmpresa extends Model
{
    protected $table = 'vistas_empresa';

    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'empresa_id',
        'visitante_id',
        'created_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class, 'empresa_id');
    }

    public function visitante(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'visitante_id');
    }
}
