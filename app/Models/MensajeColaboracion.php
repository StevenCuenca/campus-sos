<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MensajeColaboracion extends Model
{
    protected $table = 'mensajes_colaboracion';

    protected $fillable = [
        'colaboracion_id',
        'remitente_id',
        'contenido',
    ];

    public function colaboracion(): BelongsTo
    {
        return $this->belongsTo(Colaboracion::class);
    }

    public function remitente(): BelongsTo
    {
        return $this->belongsTo(User::class, 'remitente_id');
    }
}
