<?php

namespace App\Http\Controllers;

use App\Models\Colaboracion;
use App\Models\MensajeColaboracion;
use App\Models\Solicitud;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class MensajeColaboracionController extends Controller
{
    // Mostrar la conversación privada.
    public function index(
        Request $request,
        Colaboracion $colaboracion
    ): Response {
        $usuario = $request->user();

        $solicitud = Solicitud::query()
            ->findOrFail($colaboracion->solicitud_id);

        $this->autorizarAcceso(
            $usuario,
            $solicitud,
            $colaboracion
        );

        $esSolicitante = $solicitud->user_id === $usuario->id;

        $participanteId = $esSolicitante
            ? $colaboracion->colaborador_id
            : $solicitud->user_id;

        $participante = User::query()
            ->select('id', 'name')
            ->findOrFail($participanteId);

        $mensajes = MensajeColaboracion::query()
            ->where('colaboracion_id', $colaboracion->id)
            ->orderByDesc('id')
            ->paginate(50)
            ->through(function (MensajeColaboracion $mensaje) use ($usuario): array {
                return [
                    'id' => $mensaje->id,
                    'contenido' => $mensaje->contenido,
                    'remitente_id' => $mensaje->remitente_id,
                    'es_propio' => $mensaje->remitente_id === $usuario->id,
                    'created_at' => $mensaje->created_at?->toISOString(),
                ];
            });

        return Inertia::render('Mensajes/Index', [
            'colaboracion' => [
                'id' => $colaboracion->id,
                'estado' => $colaboracion->estado,
            ],

            'solicitud' => [
                'id' => $solicitud->id,
                'titulo' => $solicitud->titulo,
                'estado' => $solicitud->estado,
            ],

            'participante' => [
                'id' => $participante->id,
                'nombre' => $participante->name,
            ],

            'mensajes' => $mensajes,

            'es_solicitante' => $esSolicitante,

            'puede_enviar' => $this->puedeEnviar(
                $solicitud,
                $colaboracion
            ),
        ]);
    }

    // Guardar un mensaje.
    public function store(
        Request $request,
        Colaboracion $colaboracion
    ): RedirectResponse {
        DB::transaction(function () use ($request, $colaboracion) {
            $solicitud = Solicitud::query()
                ->lockForUpdate()
                ->findOrFail($colaboracion->solicitud_id);

            $colaboracion->refresh();

            $usuario = $request->user();

            $this->autorizarAcceso(
                $usuario,
                $solicitud,
                $colaboracion
            );

            if (! $this->puedeEnviar($solicitud, $colaboracion)) {
                throw ValidationException::withMessages([
                    'contenido' => 'Esta conversación está cerrada y no admite nuevos mensajes.',
                ]);
            }

            $datos = $request->validate([
                'contenido' => [
                    'required',
                    'string',
                    'max:1000',
                ],
            ], [
                'contenido.required' => 'Debes escribir un mensaje.',
                'contenido.string' => 'El mensaje debe ser un texto válido.',
                'contenido.max' => 'El mensaje no puede superar los 1000 caracteres.',
            ]);

            MensajeColaboracion::query()->create([
                'colaboracion_id' => $colaboracion->id,
                'remitente_id' => $usuario->id,
                'contenido' => $datos['contenido'],
            ]);
        });

        return redirect()->route(
            'colaboraciones.mensajes.index',
            $colaboracion
        );
    }

    // Verificar que el usuario pertenece a la conversación.
    private function autorizarAcceso(
        User $usuario,
        Solicitud $solicitud,
        Colaboracion $colaboracion
    ): void {
        $esParticipante =
            $solicitud->user_id === $usuario->id ||
            $colaboracion->colaborador_id === $usuario->id;

        abort_unless(
            $usuario->role === 'estudiante' && $esParticipante,
            403,
            'No tienes permiso para acceder a esta conversación.'
        );

        abort_unless(
            in_array($colaboracion->estado, [
                'aceptada',
                'en_proceso',
                'completada',
                'confirmada',
                'cancelada',
            ], true),
            403,
            'Esta colaboración todavía no tiene una conversación habilitada.'
        );
    }

    // Determinar si la conversación permite nuevos mensajes.
    private function puedeEnviar(
        Solicitud $solicitud,
        Colaboracion $colaboracion
    ): bool {
        return $solicitud->estado === 'en_proceso'
            && in_array($colaboracion->estado, [
                'aceptada',
                'en_proceso',
            ], true);
    }
}
