<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * Plantilla principal de la aplicación.
     */
    protected $rootView = 'app';

    /**
     * Determina la versión actual de los recursos.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Datos compartidos con las páginas de Inertia.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $usuario = $request->user();

        return [
            ...parent::share($request),

            'name' => config('app.name'),

            'auth' => [
                'user' => $usuario,
            ],

            'sidebarOpen' =>
                ! $request->hasCookie('sidebar_state') ||
                $request->cookie('sidebar_state') === 'true',

            'notificacionesSinLeer' => fn (): int =>
                $usuario?->role === 'estudiante'
                    ? $usuario->unreadNotifications()->count()
                    : 0,
        ];
    }
}
