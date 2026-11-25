<?php

namespace App\Http\Controllers;

use App\Models\Colaboracion;
use App\Models\Facultad;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class RankingController extends Controller
{
    private const PUNTOS_POR_AYUDA = 10;

    public function index(Request $request): Response
    {
        // Contabilizar únicamente colaboraciones verificadas.
        $estadisticas = DB::table('colaboracions as c')
            ->join('users as u', 'u.id', '=', 'c.colaborador_id')
            ->where('c.estado', 'confirmada')
            ->whereNotNull('c.confirmada_en')
            ->whereNotNull('u.facultad_id')
            ->where('u.role', 'estudiante')
            ->select('u.facultad_id')
            ->selectRaw('COUNT(c.id) as ayudas_confirmadas')
            ->selectRaw('COUNT(DISTINCT u.id) as colaboradores_activos')
            ->groupBy('u.facultad_id')
            ->get()
            ->keyBy('facultad_id');

        // Obtener información de todas las facultades.
        $facultades = Facultad::query()
            ->withCount([
                'users as participantes' => function ($query) {
                    $query->where('role', 'estudiante');
                },
            ])
            ->get()
            ->map(function ($facultad) use ($estadisticas) {
                $estadistica = $estadisticas->get($facultad->id);

                $ayudas = (int) ($estadistica->ayudas_confirmadas ?? 0);

                $colaboradores = (int) (
                    $estadistica->colaboradores_activos ?? 0
                );

                $participacion = $facultad->total_estudiantes > 0
                    ? ($facultad->participantes / $facultad->total_estudiantes) * 100
                    : 0;

                $indiceColaboracion = $facultad->participantes > 0
                    ? ($colaboradores / $facultad->participantes) * 100
                    : 0;

                return [
                    'id' => $facultad->id,
                    'nombre' => $facultad->nombre,
                    'participantes' => $facultad->participantes,
                    'total_estudiantes' => $facultad->total_estudiantes,
                    'participacion' => round($participacion, 2),
                    'ayudas_confirmadas' => $ayudas,
                    'colaboradores_activos' => $colaboradores,
                    'puntos' => $ayudas * self::PUNTOS_POR_AYUDA,
                    'indice_colaboracion' => round($indiceColaboracion, 2),
                ];
            })
            ->sortBy([
                ['puntos', 'desc'],
                ['nombre', 'asc'],
            ])
            ->values();

        // Las facultades con los mismos puntos comparten posición.
        $posicion = 0;
        $puntosAnteriores = null;

        $facultades = $facultades->map(
            function ($facultad, $indice) use (
                &$posicion,
                &$puntosAnteriores
            ) {
                if ($facultad['puntos'] !== $puntosAnteriores) {
                    $posicion = $indice + 1;
                }

                $puntosAnteriores = $facultad['puntos'];

                return [
                    ...$facultad,
                    'posicion' => $posicion,
                ];
            }
        );

        // Estadísticas personales del usuario autenticado.
        $misAyudas = Colaboracion::query()
            ->where('colaborador_id', $request->user()->id)
            ->where('estado', 'confirmada')
            ->whereNotNull('confirmada_en')
            ->count();

        return Inertia::render('Ranking/Index', [
            'facultades' => $facultades,

            'totalParticipantes' => $facultades->sum('participantes'),

            'participacionPromedio' => round(
                $facultades->avg('participacion') ?? 0,
                2
            ),

            'totalAyudas' => $facultades->sum('ayudas_confirmadas'),

            'totalPuntos' => $facultades->sum('puntos'),

            'totalColaboradores' => $facultades->sum('colaboradores_activos'),

            'misAyudas' => $misAyudas,

            'misPuntos' => $misAyudas * self::PUNTOS_POR_AYUDA,

            'puntosPorAyuda' => self::PUNTOS_POR_AYUDA,
        ]);
    }
}
