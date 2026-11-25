<?php

namespace App\Http\Controllers;

use App\Models\Colaboracion;
use App\Models\Solicitud;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ValoracionColaboracionController extends Controller
{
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

            // Solo el solicitante puede valorar la ayuda.
            abort_unless(
                $usuario->role === 'estudiante'
                && $solicitud->user_id === $usuario->id,
                403,
                'No tienes permiso para valorar esta colaboración.'
            );

            // La ayuda debe estar confirmada.
            if (
                $colaboracion->estado !== 'confirmada'
                || $solicitud->estado !== 'confirmada'
                || $colaboracion->confirmada_en === null
            ) {
                throw ValidationException::withMessages([
                    'valoracion' => 'Debes confirmar la ayuda antes de publicar una valoración.',
                ]);
            }

            // Impedir valoraciones duplicadas.
            if ($colaboracion->valoracion()->exists()) {
                throw ValidationException::withMessages([
                    'valoracion' => 'Esta colaboración ya tiene una valoración.',
                ]);
            }

            // Validar los datos recibidos.
            $datos = $request->validate([
                'puntuacion' => [
                    'required',
                    'integer',
                    'min:1',
                    'max:5',
                ],

                'comentario' => [
                    'nullable',
                    'string',
                    'max:500',
                ],
            ], [
                'puntuacion.required' => 'Debes seleccionar una puntuación.',
                'puntuacion.integer' => 'La puntuación debe ser un número entero.',
                'puntuacion.min' => 'La puntuación mínima es de una estrella.',
                'puntuacion.max' => 'La puntuación máxima es de cinco estrellas.',
                'comentario.string' => 'El comentario debe ser un texto válido.',
                'comentario.max' => 'El comentario no puede superar los 500 caracteres.',
            ]);

            // Guardar mediante la relación Eloquent.
            $colaboracion->valoracion()->create([
                'puntuacion' => $datos['puntuacion'],
                'comentario' => $datos['comentario'] ?? null,
            ]);

            $colaboracion->colaborador->notify(
                new \App\Notifications\ActividadColaboracion(
                    'valoracion_recibida',
                    $solicitud->titulo,
                    $usuario->name,
                    $solicitud->id,
                    $colaboracion->id
                )
            );
        });

        return back()->with(
            'success',
            'Valoración publicada correctamente.'
        );
    }
}
