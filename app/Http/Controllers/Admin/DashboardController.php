<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Colaboracion;
use App\Models\Facultad;
use App\Models\Solicitud;
use App\Models\User;
use App\Models\ValoracionColaboracion;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $reglasHasta = [
            'nullable',
            'date_format:Y-m-d',
        ];

        if ($request->filled('desde')) {
            $reglasHasta[] = 'after_or_equal:desde';
        }

        $filtros = $request->validate([
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => $reglasHasta,
        ]);

        $desde = $filtros['desde'] ?? null;
        $hasta = $filtros['hasta'] ?? null;

        $zonaHoraria = 'America/Guayaquil';

        $ahora = now()->utc();

        // Consulta base de solicitudes.
        $solicitudes = Solicitud::query();

        // Filtrar por fecha de publicación.
        if ($desde) {
            $inicio = CarbonImmutable::parse(
                $desde,
                $zonaHoraria
            )->startOfDay()->utc();

            $solicitudes->where(
                'solicitudes.created_at',
                '>=',
                $inicio
            );
        }

        if ($hasta) {
            $fin = CarbonImmutable::parse(
                $hasta,
                $zonaHoraria
            )->startOfDay()->addDay()->utc();

            $solicitudes->where(
                'solicitudes.created_at',
                '<',
                $fin
            );
        }

        // Estadísticas generales.
        $totalSolicitudes = (clone $solicitudes)->count();

        $activasBase = (clone $solicitudes)
            ->where('estado', 'activa');

        $programadas = (clone $activasBase)
            ->where('inicia_en', '>', $ahora)
            ->count();

        $expiradas = (clone $activasBase)
            ->where(function ($query) use ($ahora) {
                $query->whereNull('inicia_en')
                    ->orWhere('inicia_en', '<=', $ahora);
            })
            ->where('expira_en', '<=', $ahora)
            ->count();

        $activas = $activasBase->count()
            - $programadas
            - $expiradas;

        $enProceso = (clone $solicitudes)
            ->where('estado', 'en_proceso')
            ->count();

        $completadas = (clone $solicitudes)
            ->where('estado', 'completada')
            ->count();

        $confirmadas = (clone $solicitudes)
            ->where('estado', 'confirmada')
            ->count();

        // Colaboraciones vinculadas a las solicitudes filtradas.
        $colaboraciones = Colaboracion::query()
            ->whereIn(
                'solicitud_id',
                (clone $solicitudes)->select('solicitudes.id')
            );

        $totalColaboraciones = (clone $colaboraciones)
            ->count();

        $ayudasConfirmadas = (clone $colaboraciones)
            ->where('estado', 'confirmada')
            ->whereNotNull('confirmada_en');

        $totalConfirmadas = (clone $ayudasConfirmadas)
            ->count();

        $totalCanceladas = (clone $colaboraciones)
            ->where('estado', 'cancelada')
            ->count();

        // Valoraciones correspondientes a ayudas confirmadas.
        $valoraciones = ValoracionColaboracion::query()
            ->whereIn(
                'colaboracion_id',
                (clone $ayudasConfirmadas)->select('id')
            );

        $totalValoraciones = (clone $valoraciones)->count();

        $promedioValoraciones = (clone $valoraciones)
            ->avg('puntuacion');

        // Porcentaje de solicitudes resueltas.
        $tasaResolucion = $totalSolicitudes > 0
            ? round(
                ($confirmadas / $totalSolicitudes) * 100,
                1
            )
            : 0;

        // Distribución por estado.
        $distribucionEstados = [
            [
                'nombre' => 'Activas',
                'total' => $activas,
                'color' => '#16A34A',
            ],
            [
                'nombre' => 'Programadas',
                'total' => $programadas,
                'color' => '#8B5CF6',
            ],
            [
                'nombre' => 'Expiradas',
                'total' => $expiradas,
                'color' => '#9CA3AF',
            ],
            [
                'nombre' => 'En proceso',
                'total' => $enProceso,
                'color' => '#2563EB',
            ],
            [
                'nombre' => 'Completadas',
                'total' => $completadas,
                'color' => '#D97706',
            ],
            [
                'nombre' => 'Confirmadas',
                'total' => $confirmadas,
                'color' => '#7A1631',
            ],
        ];

        // Solicitudes agrupadas por categoría.
        $categorias = (clone $solicitudes)
            ->select('solicitudes.categoria')
            ->selectRaw('COUNT(*) AS total')
            ->groupBy('solicitudes.categoria')
            ->orderByDesc('total')
            ->orderBy('solicitudes.categoria')
            ->get()
            ->map(fn ($fila): array => [
                'nombre' => $fila->categoria,
                'total' => (int) $fila->total,
            ])
            ->values();

        // Solicitudes agrupadas por facultad del solicitante.
        $facultades = (clone $solicitudes)
            ->leftJoin(
                'users',
                'solicitudes.user_id',
                '=',
                'users.id'
            )
            ->leftJoin(
                'facultades',
                'users.facultad_id',
                '=',
                'facultades.id'
            )
            ->selectRaw("
                COALESCE(
                    facultades.nombre,
                    'Sin facultad'
                ) AS nombre,
                COUNT(*) AS total
            ")
            ->groupBy(
                'facultades.id',
                'facultades.nombre'
            )
            ->orderByDesc('total')
            ->orderBy('nombre')
            ->get()
            ->map(fn ($fila): array => [
                'nombre' => $fila->nombre,
                'total' => (int) $fila->total,
            ])
            ->values();

        return Inertia::render('Admin/Dashboard', [
            'filtros' => [
                'desde' => $desde,
                'hasta' => $hasta,
            ],

            'estadisticas' => [
                'estudiantes' => User::query()
                    ->where('role', 'estudiante')
                    ->count(),

                'facultades' => Facultad::query()->count(),

                'solicitudes' => $totalSolicitudes,

                'colaboraciones' => $totalColaboraciones,

                'ayudas_confirmadas' => $totalConfirmadas,

                'cancelaciones' => $totalCanceladas,

                'tasa_resolucion' => $tasaResolucion,

                'puntos_generados' => $totalConfirmadas * 10,

                'valoraciones' => $totalValoraciones,

                'reputacion_promedio' =>
                    $promedioValoraciones !== null
                        ? round(
                            (float) $promedioValoraciones,
                            2
                        )
                        : null,
            ],

            'distribucion_estados' => $distribucionEstados,

            'categorias' => $categorias,

            'facultades' => $facultades,
        ]);
    }
}
