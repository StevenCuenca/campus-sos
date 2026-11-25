<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Inertia\Inertia;
use Inertia\Response;

class NotificacionController extends Controller
{
    public function index(Request $request): Response
    {
        $usuario = $request->user();

        $filtro = $request->query('filtro', 'todas');

        if (! in_array($filtro, ['todas', 'sin_leer', 'leidas'], true)) {
            $filtro = 'todas';
        }

        $consulta = $usuario->notifications();

        if ($filtro === 'sin_leer') {
            $consulta->whereNull('read_at');
        }

        if ($filtro === 'leidas') {
            $consulta->whereNotNull('read_at');
        }

        $notificaciones = $consulta
            ->latest()
            ->paginate(20)
            ->withQueryString()
            ->through(function (DatabaseNotification $notificacion): array {
                return [
                    'id' => $notificacion->id,
                    'tipo' => $notificacion->data['tipo'],
                    'titulo' => $notificacion->data['titulo'],
                    'mensaje' => $notificacion->data['mensaje'],
                    'url' => $notificacion->data['url'],
                    'solicitud_id' => $notificacion->data['solicitud_id'],
                    'colaboracion_id' => $notificacion->data['colaboracion_id'],
                    'leida' => $notificacion->read_at !== null,
                    'read_at' => $notificacion->read_at?->toISOString(),
                    'created_at' => $notificacion->created_at?->toISOString(),
                ];
            });

        return Inertia::render('Notificaciones/Index', [
            'notificaciones' => $notificaciones,
            'sinLeer' => $usuario->unreadNotifications()->count(),
            'total' => $usuario->notifications()->count(),
            'filtro' => $filtro,
        ]);
    }

    public function marcarLeida(
        Request $request,
        string $notificacion
    ): RedirectResponse {
        $registro = $request->user()
            ->notifications()
            ->whereKey($notificacion)
            ->firstOrFail();

        $registro->markAsRead();

        return back();
    }

    public function marcarTodasLeidas(
        Request $request
    ): RedirectResponse {
        $request->user()
            ->unreadNotifications()
            ->update([
                'read_at' => now(),
            ]);

        return back();
    }
}
