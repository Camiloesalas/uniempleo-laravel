<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\UploadedFile;

class CvArchivo extends Model
{
    protected $table = 'cv_archivos';

    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'usuario_id',
        'nombre_original',
        'mime_type',
        'contenido_base64',
        'updated_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'updated_at' => 'datetime',
        ];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    /**
     * Store PDF both on local/tmp disk and permanently in cv_archivos table
     * so serverless deployments (Vercel) never lose uploaded CVs across cold starts.
     */
    public static function storeForUser(int $usuarioId, UploadedFile $file): string
    {
        $storedPath = $file->store('cvs', 'local');
        $cvPath = is_string($storedPath) && str_starts_with($storedPath, 'cvs/')
            ? $storedPath
            : "cvs/cv_{$usuarioId}_".bin2hex(random_bytes(8)).'.pdf';

        $realPath = $file->getRealPath();
        $rawBytes = $realPath !== false && is_file($realPath)
            ? (string) file_get_contents($realPath)
            : (string) $file->get();

        self::updateOrCreate(
            ['usuario_id' => $usuarioId],
            [
                'nombre_original' => mb_substr((string) $file->getClientOriginalName(), 0, 191),
                'mime_type' => 'application/pdf',
                'contenido_base64' => base64_encode($rawBytes),
                'updated_at' => now(),
            ]
        );

        return $cvPath;
    }
}
