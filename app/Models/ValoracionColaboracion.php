<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ValoracionColaboracion extends Model
{
    protected $table = 'valoraciones_colaboracion';

    protected $fillable = [
        'colaboracion_id',
        'puntuacion',
        'comentario',
    ];

    protected function casts(): array
    {
        return [
            'puntuacion' => 'integer',
        ];
    }

    public function colaboracion(): BelongsTo
    {
        return $this->belongsTo(Colaboracion::class);
    }
}
