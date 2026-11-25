<?php

namespace App\Http\Controllers;

use App\Models\Solicitud;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class SolicitudController extends Controller
{
    // READ - Mostrar solicitudes propias y colaboraciones.
    public function index(): Response
    {
        $solicitudes = Solicitud::query()
            ->where('user_id', auth()->id())
            ->with([
                'colaboraciones.valoracion',
                'colaboraciones.colaborador' => function ($query) {
                    $query->select('id', 'name')
                        ->withAvg(
                            'valoracionesRecibidas as reputacion_promedio',
                            'puntuacion'
                        )
                        ->withCount(
                            'valoracionesRecibidas as reputacion_total'
                        );
                },
            ])
            ->latest()
            ->get()
            ->map(function (Solicitud $solicitud): array {
                return [
                    'id' => $solicitud->id,
                    'titulo' => $solicitud->titulo,
                    'descripcion' => $solicitud->descripcion,
                    'categoria' => $solicitud->categoria,
                    'ubicacion' => $solicitud->ubicacion,
                    'urgencia' => $solicitud->urgencia,
                    'estado' => $solicitud->estado,

                    'inicia_en' => $solicitud->inicia_en?->toISOString(),
                    'expira_en' => $solicitud->expira_en?->toISOString(),

                    'estado_temporal' => $solicitud->estadoTemporal(),

                    'puede_eliminar' =>
                        $solicitud->estado === 'activa' &&
                        ! $solicitud->colaboraciones
                            ->contains('estado', 'cancelada'),

                    'colaboraciones' => $solicitud->colaboraciones
                        ->map(function ($colaboracion): array {
                            return [
                                'id' => $colaboracion->id,
                                'colaborador_id' => $colaboracion->colaborador_id,
                                'nombre' => $colaboracion->colaborador?->name,

                                'reputacion_promedio' =>
                                    $colaboracion->colaborador?->reputacion_promedio !== null
                                        ? round((float) $colaboracion->colaborador->reputacion_promedio, 2)
                                        : null,

                                'reputacion_total' =>
                                    (int) ($colaboracion->colaborador?->reputacion_total ?? 0),

                                'valoracion' => $colaboracion->valoracion
                                    ? [
                                        'puntuacion' => $colaboracion->valoracion->puntuacion,
                                        'comentario' => $colaboracion->valoracion->comentario,
                                    ]
                                    : null,
                                'mensaje' => $colaboracion->mensaje,
                                'estado' => $colaboracion->estado,
                                'aceptada_en' => $colaboracion->aceptada_en?->toISOString(),
                                'completada_en' => $colaboracion->completada_en?->toISOString(),
                                'confirmada_en' => $colaboracion->confirmada_en?->toISOString(),

                                'cancelada_en' => $colaboracion->cancelada_en?->toISOString(),
                                'motivo_cancelacion' => $colaboracion->motivo_cancelacion,
                                'cancelada_por' => $colaboracion->cancelada_por,

                                'created_at' => $colaboracion->created_at?->toISOString(),
                            ];
                        })
                        ->values(),
                ];
            });

        return Inertia::render('Solicitudes/Index', [
            'solicitudes' => $solicitudes,
        ]);
    }

    // Mostrar formulario para crear una solicitud.
    public function create(): Response
    {
        return Inertia::render('Solicitudes/Create');
    }

    // CREATE - Guardar una nueva solicitud.
    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'titulo' => ['required', 'string', 'max:255'],
            'descripcion' => ['required', 'string'],
            'categoria' => ['required', 'string', 'max:100'],
            'ubicacion' => ['required', 'string', 'max:255'],
            'urgencia' => ['required', 'in:baja,media,alta'],
            'inicia_en' => ['required', 'date'],
            'expira_en' => ['required', 'date', 'after:inicia_en'],
        ]);

        /** @var User $user */
        $user = $request->user();

        $user->solicitudes()->create([
            ...$datos,
            'estado' => 'activa',
        ]);

        return redirect()
            ->route('solicitudes.index')
            ->with('success', 'Solicitud creada correctamente.');
    }

    // Mostrar formulario para editar.
    public function edit(Solicitud $solicitud): Response
    {
        abort_unless(
            $solicitud->user_id === auth()->id(),
            403
        );

        abort_if(
            $solicitud->estadoTemporal() === 'expirada',
            403,
            'Esta solicitud ya expiró y no puede editarse.'
        );

        abort_if(
            $solicitud->estado !== 'activa',
            403,
            'No puedes editar una solicitud que ya tiene una colaboración aceptada.'
        );

        return Inertia::render('Solicitudes/Edit', [
            'solicitud' => $solicitud,
        ]);
    }

    // UPDATE - Actualizar una solicitud.
    public function update(
        Request $request,
        Solicitud $solicitud
    ): RedirectResponse {
        abort_unless(
            $solicitud->user_id === auth()->id(),
            403
        );

        $datos = $request->validate([
            'titulo' => ['required', 'string', 'max:255'],
            'descripcion' => ['required', 'string'],
            'categoria' => ['required', 'string', 'max:100'],
            'ubicacion' => ['required', 'string', 'max:255'],
            'urgencia' => ['required', 'in:baja,media,alta'],
            'inicia_en' => ['required', 'date'],
            'expira_en' => ['required', 'date', 'after:inicia_en'],
        ]);

        DB::transaction(function () use ($solicitud, $datos) {
            $solicitud = Solicitud::query()
                ->lockForUpdate()
                ->findOrFail($solicitud->id);

            abort_unless(
                $solicitud->user_id === auth()->id(),
                403
            );

            abort_if(
                $solicitud->estadoTemporal() === 'expirada',
                403,
                'Esta solicitud ya expiró y no puede modificarse.'
            );

            abort_if(
                $solicitud->estado !== 'activa',
                403,
                'No puedes modificar una solicitud con una colaboración aceptada.'
            );

            $solicitud->update($datos);
        });

        return redirect()
            ->route('solicitudes.index')
            ->with('success', 'Solicitud actualizada correctamente.');
    }

    // DELETE - Eliminar una solicitud.
    public function destroy(Solicitud $solicitud): RedirectResponse
    {
        DB::transaction(function () use ($solicitud) {
            $solicitud = Solicitud::query()
                ->lockForUpdate()
                ->findOrFail($solicitud->id);

            abort_unless(
                $solicitud->user_id === auth()->id(),
                403
            );

            abort_if(
                $solicitud->estado !== 'activa',
                403,
                'No puedes eliminar una solicitud con una colaboración aceptada.'
            );

            // Proteger el historial de cancelaciones.
            abort_if(
                $solicitud->colaboraciones()
                    ->where('estado', 'cancelada')
                    ->exists(),
                403,
                'No puedes eliminar esta solicitud porque tiene un historial de colaboraciones canceladas.'
            );

            $solicitud->delete();
        });

        return redirect()
            ->route('solicitudes.index')
            ->with('success', 'Solicitud eliminada correctamente.');
    }

    // EXPLORAR - Solicitudes disponibles de otros estudiantes.
    public function explorar(Request $request): Response
    {
        $usuarioId = $request->user()->id;
        $ahora = now();

        $solicitudes = Solicitud::query()
            ->with('user:id,name')
            ->withExists([
                'colaboraciones as ya_ofrecio' => function ($query) use ($usuarioId) {
                    $query->where('colaborador_id', $usuarioId);
                },
            ])
            ->where('user_id', '!=', $usuarioId)
            ->where('estado', 'activa')
            ->where('inicia_en', '<=', $ahora)
            ->where('expira_en', '>', $ahora)
            ->whereDoesntHave('colaboraciones', function ($query) {
                $query->whereIn('estado', [
                    'aceptada',
                    'en_proceso',
                    'completada',
                    'confirmada',
                ]);
            })
            ->latest()
            ->get()
            ->map(function (Solicitud $solicitud): array {
                return [
                    'id' => $solicitud->id,
                    'titulo' => $solicitud->titulo,
                    'descripcion' => $solicitud->descripcion,
                    'categoria' => $solicitud->categoria,
                    'ubicacion' => $solicitud->ubicacion,
                    'urgencia' => $solicitud->urgencia,
                    'inicia_en' => $solicitud->inicia_en?->toISOString(),
                    'expira_en' => $solicitud->expira_en?->toISOString(),
                    'autor' => $solicitud->user?->name,
                    'ya_ofrecio' => (bool) $solicitud->ya_ofrecio,
                ];
            });

        return Inertia::render('Solicitudes/Explorar', [
            'solicitudes' => $solicitudes,
        ]);
    }
}
