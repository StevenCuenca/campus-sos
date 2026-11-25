<?php

namespace App\Http\Controllers;

use App\Models\Colaboracion;
use App\Models\Solicitud;
use App\Models\User;
use App\Notifications\ActividadColaboracion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ColaboracionController extends Controller
{
    // Mostrar las colaboraciones del usuario autenticado.
    public function index(Request $request): Response
    {
        $colaboraciones = Colaboracion::query()
            ->where('colaborador_id', $request->user()->id)
            ->with(['solicitud.user:id,name', 'valoracion'])
            ->latest()
            ->get()
            ->map(function (Colaboracion $colaboracion): array {
                $solicitud = $colaboracion->solicitud;

                return [
                    'id' => $colaboracion->id,
                    'estado' => $colaboracion->estado,
                    'mensaje' => $colaboracion->mensaje,
                    'created_at' => $colaboracion->created_at?->toISOString(),
                    'aceptada_en' => $colaboracion->aceptada_en?->toISOString(),
                    'completada_en' => $colaboracion->completada_en?->toISOString(),
                    'confirmada_en' => $colaboracion->confirmada_en?->toISOString(),

                    'valoracion' => $colaboracion->valoracion
                        ? [
                            'puntuacion' => $colaboracion->valoracion->puntuacion,
                            'comentario' => $colaboracion->valoracion->comentario,
                        ]
                        : null,

                    'cancelada_en' => $colaboracion->cancelada_en?->toISOString(),
                    'motivo_cancelacion' => $colaboracion->motivo_cancelacion,
                    'cancelada_por' => $colaboracion->cancelada_por,

                    'solicitud' => [
                        'id' => $solicitud->id,
                        'titulo' => $solicitud->titulo,
                        'descripcion' => $solicitud->descripcion,
                        'categoria' => $solicitud->categoria,
                        'ubicacion' => $solicitud->ubicacion,
                        'urgencia' => $solicitud->urgencia,
                        'estado' => $solicitud->estado,
                        'estado_temporal' => $solicitud->estadoTemporal(),
                        'autor' => $solicitud->user?->name,
                        'inicia_en' => $solicitud->inicia_en?->toISOString(),
                        'expira_en' => $solicitud->expira_en?->toISOString(),
                    ],
                ];
            });

        return Inertia::render('Colaboraciones/Index', [
            'colaboraciones' => $colaboraciones,
        ]);
    }

    // Un estudiante ofrece ayuda a una solicitud.
    public function store(
        Request $request,
        Solicitud $solicitud
    ): RedirectResponse {
        $datos = $request->validate([
            'mensaje' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($request, $solicitud, $datos) {
            $solicitud = Solicitud::query()
                ->lockForUpdate()
                ->findOrFail($solicitud->id);

            if ($solicitud->user_id === $request->user()->id) {
                throw ValidationException::withMessages([
                    'mensaje' => 'No puedes ofrecer ayuda a tu propia solicitud.',
                ]);
            }

            if (
                $solicitud->estado !== 'activa' ||
                $solicitud->estadoTemporal() !== 'activa'
            ) {
                throw ValidationException::withMessages([
                    'mensaje' => 'Esta solicitud no está disponible para recibir ayuda.',
                ]);
            }

            if (
                $solicitud->colaboraciones()
                    ->where('colaborador_id', $request->user()->id)
                    ->exists()
            ) {
                throw ValidationException::withMessages([
                    'mensaje' => 'Ya ofreciste ayuda a esta solicitud.',
                ]);
            }

            if (
                $solicitud->colaboraciones()
                    ->whereIn('estado', [
                        'aceptada',
                        'en_proceso',
                        'completada',
                        'confirmada',
                    ])
                    ->exists()
            ) {
                throw ValidationException::withMessages([
                    'mensaje' => 'Esta solicitud ya tiene una colaboración seleccionada.',
                ]);
            }

            $colaboracion = $solicitud->colaboraciones()->create([
                'colaborador_id' => $request->user()->id,
                'mensaje' => $datos['mensaje'] ?? null,
                'estado' => 'pendiente',
            ]);

            $this->notificar(
                $solicitud->user,
                'nueva_oferta',
                $solicitud,
                $colaboracion,
                $request->user()->name
            );
        });

        return back()->with(
            'success',
            'Tu ofrecimiento de ayuda fue registrado correctamente.'
        );
    }

    // El propietario acepta una oferta de ayuda.
    public function aceptar(
        Request $request,
        Colaboracion $colaboracion
    ): RedirectResponse {
        DB::transaction(function () use ($request, $colaboracion) {
            $solicitud = Solicitud::query()
                ->lockForUpdate()
                ->findOrFail($colaboracion->solicitud_id);

            $colaboracion->refresh();

            abort_unless(
                $solicitud->user_id === $request->user()->id,
                403
            );

            if (
                $solicitud->estado !== 'activa' ||
                $solicitud->estadoTemporal() !== 'activa' ||
                $colaboracion->estado !== 'pendiente'
            ) {
                throw ValidationException::withMessages([
                    'colaboracion' => 'Esta oferta ya no puede aceptarse.',
                ]);
            }

            if (
                $solicitud->colaboraciones()
                    ->whereIn('estado', [
                        'aceptada',
                        'en_proceso',
                        'completada',
                        'confirmada',
                    ])
                    ->exists()
            ) {
                throw ValidationException::withMessages([
                    'colaboracion' => 'Ya existe una colaboración seleccionada.',
                ]);
            }

            $colaboracion->update([
                'estado' => 'aceptada',
                'aceptada_en' => now(),
            ]);

            $solicitud->update([
                'estado' => 'en_proceso',
            ]);

            $this->notificar(
                $colaboracion->colaborador,
                'oferta_aceptada',
                $solicitud,
                $colaboracion,
                $request->user()->name
            );

            $otrasOfertas = $solicitud->colaboraciones()
                ->where('id', '!=', $colaboracion->id)
                ->where('estado', 'pendiente')
                ->with('colaborador')
                ->get();

            foreach ($otrasOfertas as $oferta) {
                $oferta->update([
                    'estado' => 'rechazada',
                ]);

                $this->notificar(
                    $oferta->colaborador,
                    'oferta_rechazada',
                    $solicitud,
                    $oferta,
                    $request->user()->name
                );
            }
        });

        return back()->with(
            'success',
            'Colaboración aceptada correctamente.'
        );
    }

    // El colaborador indica que ya realizó la ayuda.
    public function completar(
        Request $request,
        Colaboracion $colaboracion
    ): RedirectResponse {
        abort_unless(
            $colaboracion->colaborador_id === $request->user()->id,
            403
        );

        DB::transaction(function () use ($request, $colaboracion) {
            $solicitud = Solicitud::query()
                ->lockForUpdate()
                ->findOrFail($colaboracion->solicitud_id);

            $colaboracion->refresh();

            abort_unless(
                $colaboracion->colaborador_id === $request->user()->id,
                403
            );

            if (
                ! in_array(
                    $colaboracion->estado,
                    ['aceptada', 'en_proceso'],
                    true
                ) ||
                $solicitud->estado !== 'en_proceso'
            ) {
                throw ValidationException::withMessages([
                    'colaboracion' => 'Esta colaboración no puede marcarse como completada.',
                ]);
            }

            $colaboracion->update([
                'estado' => 'completada',
                'completada_en' => now(),
            ]);

            $solicitud->update([
                'estado' => 'completada',
            ]);

            $this->notificar(
                $solicitud->user,
                'ayuda_completada',
                $solicitud,
                $colaboracion,
                $request->user()->name
            );
        });

        return back()->with(
            'success',
            'Ayuda completada. Esperando la confirmación del solicitante.'
        );
    }

    // El propietario confirma que recibió la ayuda.
    public function confirmar(
        Request $request,
        Colaboracion $colaboracion
    ): RedirectResponse {
        DB::transaction(function () use ($request, $colaboracion) {
            $solicitud = Solicitud::query()
                ->lockForUpdate()
                ->findOrFail($colaboracion->solicitud_id);

            $colaboracion->refresh();

            abort_unless(
                $solicitud->user_id === $request->user()->id,
                403
            );

            if (
                $colaboracion->estado !== 'completada' ||
                $solicitud->estado !== 'completada' ||
                $colaboracion->confirmada_en !== null
            ) {
                throw ValidationException::withMessages([
                    'colaboracion' => 'Esta ayuda no puede confirmarse.',
                ]);
            }

            $colaboracion->update([
                'estado' => 'confirmada',
                'confirmada_en' => now(),
            ]);

            $solicitud->update([
                'estado' => 'confirmada',
            ]);

            $this->notificar(
                $colaboracion->colaborador,
                'ayuda_confirmada',
                $solicitud,
                $colaboracion,
                $request->user()->name
            );
        });

        return back()->with(
            'success',
            'Ayuda confirmada correctamente.'
        );
    }

    // Cancelar una colaboración seleccionada.
    public function cancelar(
        Request $request,
        Colaboracion $colaboracion
    ): RedirectResponse {
        DB::transaction(function () use ($request, $colaboracion) {
            $solicitud = Solicitud::query()
                ->lockForUpdate()
                ->findOrFail($colaboracion->solicitud_id);

            $colaboracion->refresh();

            $usuario = $request->user();

            $esSolicitante = $solicitud->user_id === $usuario->id;

            $esColaborador = $colaboracion->colaborador_id === $usuario->id;

            // Solo los participantes pueden cancelar.
            abort_unless(
                $esSolicitante || $esColaborador,
                403
            );

            // No se puede cancelar una ayuda completada,
            // confirmada, pendiente, rechazada o ya cancelada.
            if (
                ! in_array(
                    $colaboracion->estado,
                    ['aceptada', 'en_proceso'],
                    true
                ) ||
                $solicitud->estado !== 'en_proceso'
            ) {
                throw ValidationException::withMessages([
                    'colaboracion' => 'Esta colaboración ya no puede cancelarse.',
                ]);
            }

            // El motivo es obligatorio.
            $datos = $request->validate([
                'motivo_cancelacion' => [
                    'required',
                    'string',
                    'min:10',
                    'max:1000',
                ],
            ], [
                'motivo_cancelacion.required' => 'Debes indicar el motivo de cancelación.',
                'motivo_cancelacion.min' => 'El motivo debe tener al menos 10 caracteres.',
                'motivo_cancelacion.max' => 'El motivo no puede superar los 1000 caracteres.',
            ]);

            // Conservar el historial de la colaboración.
            $colaboracion->update([
                'estado' => 'cancelada',
                'cancelada_en' => now(),
                'motivo_cancelacion' => $datos['motivo_cancelacion'],
                'cancelada_por' => $esSolicitante
                    ? 'solicitante'
                    : 'colaborador',
            ]);

            // Liberar el SOS.
            // Su disponibilidad depende de sus fechas.
            $solicitud->update([
                'estado' => 'activa',
            ]);

            // Notificar únicamente al otro participante.
            if ($esSolicitante) {
                $this->notificar(
                    $colaboracion->colaborador,
                    'cancelada_por_solicitante',
                    $solicitud,
                    $colaboracion,
                    $usuario->name
                );
            } else {
                $this->notificar(
                    $solicitud->user,
                    'cancelada_por_colaborador',
                    $solicitud,
                    $colaboracion,
                    $usuario->name
                );
            }
        });

        return back()->with(
            'success',
            'Colaboración cancelada correctamente.'
        );
    }

    // Método reutilizable para enviar notificaciones.
    private function notificar(
        User $destinatario,
        string $tipo,
        Solicitud $solicitud,
        Colaboracion $colaboracion,
        string $nombreEstudiante
    ): void {
        $destinatario->notify(
            new ActividadColaboracion(
                $tipo,
                $solicitud->titulo,
                $nombreEstudiante,
                $solicitud->id,
                $colaboracion->id
            )
        );
    }
}
