<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ActividadColaboracion extends Notification
{
    use Queueable;

    public function __construct(
        private string $tipo,
        private string $tituloSolicitud,
        private string $nombreEstudiante,
        private int $solicitudId,
        private int $colaboracionId
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $contenido = match ($this->tipo) {

            'nueva_oferta' => [
                'titulo' => 'Nueva oferta de ayuda',
                'mensaje' => "{$this->nombreEstudiante} quiere ayudarte con tu solicitud: {$this->tituloSolicitud}.",
                'url' => '/solicitudes',
            ],

            'oferta_aceptada' => [
                'titulo' => 'Colaboración aceptada',
                'mensaje' => "{$this->nombreEstudiante} ha aceptado tu ayuda para: {$this->tituloSolicitud}.",
                'url' => '/colaboraciones',
            ],

            'oferta_rechazada' => [
                'titulo' => 'Oferta no seleccionada',
                'mensaje' => "Se ha seleccionado a otro colaborador para la solicitud: {$this->tituloSolicitud}. Gracias por ofrecer tu ayuda.",
                'url' => '/colaboraciones',
            ],

            'ayuda_completada' => [
                'titulo' => 'Ayuda completada',
                'mensaje' => "{$this->nombreEstudiante} ha completado la ayuda para: {$this->tituloSolicitud}. Confirma si la recibiste correctamente.",
                'url' => '/solicitudes',
            ],

            'ayuda_confirmada' => [
                'titulo' => '¡Ganaste 10 puntos!',
                'mensaje' => "{$this->nombreEstudiante} ha confirmado tu ayuda en: {$this->tituloSolicitud}. Has ganado 10 puntos de colaboración.",
                'url' => '/colaboraciones',
            ],

            'cancelada_por_solicitante' => [
                'titulo' => 'Colaboración cancelada',
                'mensaje' => "{$this->nombreEstudiante} ha cancelado la colaboración para: {$this->tituloSolicitud}. Consulta el motivo en Mis colaboraciones.",
                'url' => '/colaboraciones',
            ],

            'cancelada_por_colaborador' => [
                'titulo' => 'Colaboración cancelada',
                'mensaje' => "{$this->nombreEstudiante} ha cancelado su colaboración para: {$this->tituloSolicitud}. Consulta el motivo en Mis SOS.",
                'url' => '/solicitudes',
            ],

            'valoracion_recibida' => [
                'titulo' => 'Nueva valoración recibida',
                'mensaje' => "{$this->nombreEstudiante} ha valorado tu ayuda en: {$this->tituloSolicitud}. Consulta tu valoración en Mis colaboraciones.",
                'url' => '/colaboraciones',
            ],

            default => throw new \InvalidArgumentException(
                'Tipo de notificación no reconocido.'
            ),
        };

        return [
            'tipo' => $this->tipo,
            'titulo' => $contenido['titulo'],
            'mensaje' => $contenido['mensaje'],
            'url' => $contenido['url'],
            'solicitud_id' => $this->solicitudId,
            'colaboracion_id' => $this->colaboracionId,
        ];
    }
}
