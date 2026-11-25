<?php

use App\Http\Controllers\Admin\EstudianteController;
use App\Http\Controllers\Admin\FacultadController;
use App\Http\Controllers\ColaboracionController;
use App\Http\Controllers\NotificacionController;
use App\Http\Controllers\RankingController;
use App\Http\Controllers\SolicitudController;
use App\Models\Colaboracion;
use App\Models\Solicitud;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

/*
|--------------------------------------------------------------------------
| RUTA PRINCIPAL
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return redirect()->route('login');
})->name('home');

/*
|--------------------------------------------------------------------------
| RUTAS AUTENTICADAS
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'verified'])->group(function () {

    /*
    |--------------------------------------------------------------------------
    | DASHBOARD PRINCIPAL
    |--------------------------------------------------------------------------
    */

    Route::get('/dashboard', function () {

        /** @var User $user */
        $user = auth()->user();

        if ($user->role === 'admin') {
            return redirect()->route('admin.dashboard');
        }

        abort_unless($user->role === 'estudiante', 403);

        $solicitudes = $user
            ->solicitudes()
            ->latest()
            ->get();

        $activas = $solicitudes
            ->filter(
                fn (Solicitud $solicitud): bool =>
                    $solicitud->estado === 'activa' &&
                    $solicitud->estadoTemporal() === 'activa'
            )
            ->count();

        $programadas = $solicitudes
            ->filter(
                fn (Solicitud $solicitud): bool =>
                    $solicitud->estado === 'activa' &&
                    $solicitud->estadoTemporal() === 'programada'
            )
            ->count();

        $expiradas = $solicitudes
            ->filter(
                fn (Solicitud $solicitud): bool =>
                    $solicitud->estado === 'activa' &&
                    $solicitud->estadoTemporal() === 'expirada'
            )
            ->count();

        $misColaboraciones = Colaboracion::query()
            ->where('colaborador_id', $user->id)
            ->get();

        $ayudasConfirmadas = $misColaboraciones
            ->where('estado', 'confirmada')
            ->whereNotNull('confirmada_en')
            ->count();

        return Inertia::render('Dashboard', [
            'estadisticas' => [
                'total' => $solicitudes->count(),
                'activas' => $activas,
                'programadas' => $programadas,
                'expiradas' => $expiradas,

                'en_proceso' => $solicitudes
                    ->where('estado', 'en_proceso')
                    ->count(),

                'completadas' => $solicitudes
                    ->where('estado', 'completada')
                    ->count(),

                'confirmadas' => $solicitudes
                    ->where('estado', 'confirmada')
                    ->count(),

                'colaboraciones' => $misColaboraciones->count(),
                'ayudas_confirmadas' => $ayudasConfirmadas,
                'puntos' => $ayudasConfirmadas * 10,
            ],

            'recientes' => $solicitudes
                ->take(3)
                ->map(fn (Solicitud $solicitud): array => [
                    'id' => $solicitud->id,
                    'titulo' => $solicitud->titulo,
                    'ubicacion' => $solicitud->ubicacion,
                    'urgencia' => $solicitud->urgencia,
                    'estado' => $solicitud->estado,
                    'estado_temporal' =>
                        $solicitud->estadoTemporal(),
                    'inicia_en' =>
                        $solicitud->inicia_en?->toISOString(),
                    'expira_en' =>
                        $solicitud->expira_en?->toISOString(),
                ])
                ->values(),
        ]);

    })->name('dashboard');

    /*
    |--------------------------------------------------------------------------
    | FUNCIONALIDADES EXCLUSIVAS DE ESTUDIANTES
    |--------------------------------------------------------------------------
    */

    Route::middleware('estudiante')->group(function () {

        // Ranking interfacultades.
        Route::get(
            '/ranking',
            [RankingController::class, 'index']
        )->name('ranking');

        // Explorar solicitudes disponibles.
        Route::get(
            '/explorar',
            [SolicitudController::class, 'explorar']
        )->name('solicitudes.explorar');

        // CRUD de solicitudes SOS.
        Route::resource(
            'solicitudes',
            SolicitudController::class
        )
            ->except(['show'])
            ->parameters([
                'solicitudes' => 'solicitud',
            ]);

        // Mostrar las colaboraciones propias.
        Route::get(
            '/colaboraciones',
            [ColaboracionController::class, 'index']
        )->name('colaboraciones.index');

        // Ofrecer ayuda.
        Route::post(
            '/solicitudes/{solicitud}/colaboraciones',
            [ColaboracionController::class, 'store']
        )->name('colaboraciones.store');

        // Aceptar una oferta.
        Route::patch(
            '/colaboraciones/{colaboracion}/aceptar',
            [ColaboracionController::class, 'aceptar']
        )->name('colaboraciones.aceptar');

        // Marcar una ayuda como completada.
        Route::patch(
            '/colaboraciones/{colaboracion}/completar',
            [ColaboracionController::class, 'completar']
        )->name('colaboraciones.completar');

        // Confirmar la ayuda recibida.
        Route::patch(
            '/colaboraciones/{colaboracion}/confirmar',
            [ColaboracionController::class, 'confirmar']
        )->name('colaboraciones.confirmar');

        // Cancelar una colaboración seleccionada.
        Route::patch(
            '/colaboraciones/{colaboracion}/cancelar',
            [ColaboracionController::class, 'cancelar']
        )->name('colaboraciones.cancelar');

        // Publicar una valoracion de la ayuda recibida.
        Route::post(
            '/colaboraciones/{colaboracion}/valoraciones',
            [\App\Http\Controllers\ValoracionColaboracionController::class, 'store']
        )->name('colaboraciones.valoraciones.store');

        // Consultar una conversacion privada.
        Route::get(
            '/colaboraciones/{colaboracion}/mensajes',
            [\App\Http\Controllers\MensajeColaboracionController::class, 'index']
        )->name('colaboraciones.mensajes.index');

        // Enviar un mensaje privado.
        Route::post(
            '/colaboraciones/{colaboracion}/mensajes',
            [\App\Http\Controllers\MensajeColaboracionController::class, 'store']
        )->middleware('throttle:30,1')
            ->name('colaboraciones.mensajes.store');

        /*
        |--------------------------------------------------------------------------
        | NOTIFICACIONES INTERNAS
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/notificaciones',
            [NotificacionController::class, 'index']
        )->name('notificaciones.index');

        Route::patch(
            '/notificaciones/leer-todas',
            [NotificacionController::class, 'marcarTodasLeidas']
        )->name('notificaciones.leer-todas');

        Route::patch(
            '/notificaciones/{notificacion}/leer',
            [NotificacionController::class, 'marcarLeida']
        )
            ->whereUuid('notificacion')
            ->name('notificaciones.leer');

    });

    /*
    |--------------------------------------------------------------------------
    | ADMINISTRACION
    |--------------------------------------------------------------------------
    */

    Route::middleware('admin')
        ->prefix('admin')
        ->name('admin.')
        ->group(function () {

            Route::get(
            '/',
            [\App\Http\Controllers\Admin\DashboardController::class, 'index']
        )->name('dashboard');

            // Administración de facultades.
            Route::resource(
                'facultades',
                FacultadController::class
            )
                ->except(['show'])
                ->parameters([
                    'facultades' => 'facultad',
                ]);

            // Administración de estudiantes.
            Route::get(
                'estudiantes',
                [EstudianteController::class, 'index']
            )->name('estudiantes.index');

            Route::put(
                'estudiantes/{estudiante}',
                [EstudianteController::class, 'update']
            )->name('estudiantes.update');

        });

});

/*
|--------------------------------------------------------------------------
| CONFIGURACION DEL USUARIO
|--------------------------------------------------------------------------
*/

require __DIR__.'/settings.php';
