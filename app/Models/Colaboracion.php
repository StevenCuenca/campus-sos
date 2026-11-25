<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Colaboracion extends Model
{
    protected $table = 'colaboracions';

    protected $fillable = [
        'solicitud_id',
        'colaborador_id',
        'estado',
        'mensaje',
        'aceptada_en',
        'completada_en',
        'confirmada_en',
        'cancelada_en',
        'motivo_cancelacion',
        'cancelada_por',
    ];

    protected function casts(): array
    {
        return [
            'aceptada_en' => 'datetime',
            'completada_en' => 'datetime',
            'confirmada_en' => 'datetime',
            'cancelada_en' => 'datetime',
        ];
    }

    public function solicitud(): BelongsTo
    {
        return $this->belongsTo(Solicitud::class);
    }

    public function colaborador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'colaborador_id');
    }

    public function valoracion(): HasOne
    {
        return $this->hasOne(
            ValoracionColaboracion::class,
            'colaboracion_id'
        );
    }
}
