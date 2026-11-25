<?php

use App\Models\Colaboracion;
use App\Models\Facultad;
use App\Models\Solicitud;
use App\Models\User;
use App\Models\ValoracionColaboracion;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->admin = User::factory()
        ->administrador()
        ->create();
});

function crearSolicitudDashboard(
    User $autor,
    array $atributos = []
): Solicitud {
    return Solicitud::query()->forceCreate(
        array_merge([
            'user_id' => $autor->id,
            'titulo' => 'Solicitud de prueba',
            'descripcion' => 'Necesito ayuda académica.',
            'categoria' => 'academico',
            'ubicacion' => 'Biblioteca UDLA',
            'urgencia' => 'media',
            'estado' => 'activa',
            'inicia_en' => now()->subHour(),
            'expira_en' => now()->addDay(),
        ], $atributos)
    );
}

function crearColaboracionDashboard(
    Solicitud $solicitud,
    User $colaborador,
    string $estado = 'confirmada'
): Colaboracion {
    return Colaboracion::query()->create([
        'solicitud_id' => $solicitud->id,
        'colaborador_id' => $colaborador->id,
        'estado' => $estado,
        'mensaje' => 'Mensaje privado de prueba',
        'aceptada_en' => now()->subHour(),

        'completada_en' => $estado === 'confirmada'
            ? now()->subMinutes(30)
            : null,

        'confirmada_en' => $estado === 'confirmada'
            ? now()
            : null,

        'cancelada_en' => $estado === 'cancelada'
            ? now()
            : null,

        'motivo_cancelacion' => $estado === 'cancelada'
            ? 'No puedo asistir a la reunión.'
            : null,

        'cancelada_por' => $estado === 'cancelada'
            ? 'colaborador'
            : null,
    ]);
}

// 1. Dashboard sin registros.

test('el dashboard administrativo funciona sin datos', function () {
    $this->actingAs($this->admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Dashboard')
            ->where('estadisticas.estudiantes', 0)
            ->where('estadisticas.facultades', 0)
            ->where('estadisticas.solicitudes', 0)
            ->where('estadisticas.colaboraciones', 0)
            ->where('estadisticas.ayudas_confirmadas', 0)
            ->where('estadisticas.cancelaciones', 0)
            ->where(
                'estadisticas.tasa_resolucion',
                fn ($valor) => (float) $valor === 0.0
            )
            ->where('estadisticas.puntos_generados', 0)
            ->where('estadisticas.valoraciones', 0)
            ->where('estadisticas.reputacion_promedio', null)
            ->has('distribucion_estados', 6)
            ->has('categorias', 0)
            ->has('facultades', 0)
        );
});

// 2. Indicadores reales y privacidad.

test('el dashboard calcula correctamente los indicadores generales', function () {
    $facultad = Facultad::query()->create([
        'nombre' => 'Facultad de Ingeniería',
        'total_estudiantes' => 100,
    ]);

    $solicitante = User::factory()
        ->estudiante()
        ->create([
            'facultad_id' => $facultad->id,
        ]);

    $colaborador = User::factory()
        ->estudiante()
        ->create();

    $primera = crearSolicitudDashboard($solicitante, [
        'estado' => 'confirmada',
    ]);

    $segunda = crearSolicitudDashboard($solicitante, [
        'estado' => 'confirmada',
    ]);

    $tercera = crearSolicitudDashboard($solicitante);

    $ayudaUno = crearColaboracionDashboard(
        $primera,
        $colaborador
    );

    $ayudaDos = crearColaboracionDashboard(
        $segunda,
        $colaborador
    );

    crearColaboracionDashboard(
        $tercera,
        $colaborador,
        'cancelada'
    );

    ValoracionColaboracion::query()->create([
        'colaboracion_id' => $ayudaUno->id,
        'puntuacion' => 5,
        'comentario' => 'Comentario privado excelente.',
    ]);

    ValoracionColaboracion::query()->create([
        'colaboracion_id' => $ayudaDos->id,
        'puntuacion' => 4,
        'comentario' => 'Comentario privado positivo.',
    ]);

    $this->actingAs($this->admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Dashboard')
            ->where('estadisticas.estudiantes', 2)
            ->where('estadisticas.facultades', 1)
            ->where('estadisticas.solicitudes', 3)
            ->where('estadisticas.colaboraciones', 3)
            ->where('estadisticas.ayudas_confirmadas', 2)
            ->where('estadisticas.cancelaciones', 1)
            ->where('estadisticas.tasa_resolucion', 66.7)
            ->where('estadisticas.puntos_generados', 20)
            ->where('estadisticas.valoraciones', 2)
            ->where('estadisticas.reputacion_promedio', 4.5)
            ->missing('mensajes')
            ->missing('valoraciones')
        )
        ->assertDontSee('Comentario privado excelente.')
        ->assertDontSee('Comentario privado positivo.')
        ->assertDontSee('Mensaje privado de prueba');
});

// 3. Distribución de los seis estados.

test('las solicitudes se clasifican correctamente por estado', function () {
    $estudiante = User::factory()
        ->estudiante()
        ->create();

    // Activa.
    crearSolicitudDashboard($estudiante);

    // Programada.
    crearSolicitudDashboard($estudiante, [
        'inicia_en' => now()->addDay(),
        'expira_en' => now()->addDays(2),
    ]);

    // Expirada.
    crearSolicitudDashboard($estudiante, [
        'inicia_en' => now()->subDays(2),
        'expira_en' => now()->subDay(),
    ]);

    // En proceso.
    crearSolicitudDashboard($estudiante, [
        'estado' => 'en_proceso',
    ]);

    // Completada.
    crearSolicitudDashboard($estudiante, [
        'estado' => 'completada',
    ]);

    // Confirmada.
    crearSolicitudDashboard($estudiante, [
        'estado' => 'confirmada',
    ]);

    $this->actingAs($this->admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Dashboard')
            ->where('estadisticas.solicitudes', 6)
            ->has('distribucion_estados', 6)

            ->where(
                'distribucion_estados.0.nombre',
                'Activas'
            )
            ->where('distribucion_estados.0.total', 1)

            ->where(
                'distribucion_estados.1.nombre',
                'Programadas'
            )
            ->where('distribucion_estados.1.total', 1)

            ->where(
                'distribucion_estados.2.nombre',
                'Expiradas'
            )
            ->where('distribucion_estados.2.total', 1)

            ->where(
                'distribucion_estados.3.nombre',
                'En proceso'
            )
            ->where('distribucion_estados.3.total', 1)

            ->where(
                'distribucion_estados.4.nombre',
                'Completadas'
            )
            ->where('distribucion_estados.4.total', 1)

            ->where(
                'distribucion_estados.5.nombre',
                'Confirmadas'
            )
            ->where('distribucion_estados.5.total', 1)
        );
});

// 4. Agrupaciones de categorías y facultades.

test('el dashboard agrupa solicitudes por categoria y facultad', function () {
    $facultad = Facultad::query()->create([
        'nombre' => 'Facultad de Ingeniería',
        'total_estudiantes' => 100,
    ]);

    $estudianteUno = User::factory()
        ->estudiante()
        ->create([
            'facultad_id' => $facultad->id,
        ]);

    $estudianteDos = User::factory()
        ->estudiante()
        ->create([
            'facultad_id' => null,
        ]);

    crearSolicitudDashboard($estudianteUno, [
        'categoria' => 'tecnologia',
    ]);

    crearSolicitudDashboard($estudianteUno, [
        'categoria' => 'tecnologia',
    ]);

    crearSolicitudDashboard($estudianteDos, [
        'categoria' => 'academico',
    ]);

    $this->actingAs($this->admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Dashboard')
            ->has('categorias', 2)
            ->where('categorias.0.nombre', 'tecnologia')
            ->where('categorias.0.total', 2)
            ->where('categorias.1.nombre', 'academico')
            ->where('categorias.1.total', 1)
            ->has('facultades', 2)
            ->where(
                'facultades.0.nombre',
                'Facultad de Ingeniería'
            )
            ->where('facultades.0.total', 2)
            ->where('facultades.1.nombre', 'Sin facultad')
            ->where('facultades.1.total', 1)
        );
});

// 5. Límites de fechas en horario ecuatoriano.

test('el filtro de fechas respeta los limites del dia en Ecuador', function () {
    $solicitante = User::factory()
        ->estudiante()
        ->create();

    $colaborador = User::factory()
        ->estudiante()
        ->create();

    // Fuera del período: un segundo antes.
    $anterior = crearSolicitudDashboard($solicitante, [
        'estado' => 'confirmada',
        'created_at' => '2026-11-24 04:59:59',
    ]);

    // Dentro del período: medianoche de Ecuador.
    $primera = crearSolicitudDashboard($solicitante, [
        'estado' => 'confirmada',
        'created_at' => '2026-11-24 05:00:00',
    ]);

    // Dentro del período: último segundo del día.
    crearSolicitudDashboard($solicitante, [
        'created_at' => '2026-11-25 04:59:59',
    ]);

    // Fuera del período: siguiente día.
    crearSolicitudDashboard($solicitante, [
        'created_at' => '2026-11-25 05:00:00',
    ]);

    $ayudaAnterior = crearColaboracionDashboard(
        $anterior,
        $colaborador
    );

    $ayudaFiltrada = crearColaboracionDashboard(
        $primera,
        $colaborador
    );

    ValoracionColaboracion::query()->create([
        'colaboracion_id' => $ayudaAnterior->id,
        'puntuacion' => 1,
    ]);

    ValoracionColaboracion::query()->create([
        'colaboracion_id' => $ayudaFiltrada->id,
        'puntuacion' => 5,
    ]);

    $this->actingAs($this->admin)
        ->get(route('admin.dashboard', [
            'desde' => '2026-11-24',
            'hasta' => '2026-11-24',
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Dashboard')
            ->where('filtros.desde', '2026-11-24')
            ->where('filtros.hasta', '2026-11-24')
            ->where('estadisticas.estudiantes', 2)
            ->where('estadisticas.solicitudes', 2)
            ->where('estadisticas.colaboraciones', 1)
            ->where('estadisticas.ayudas_confirmadas', 1)
            ->where('estadisticas.puntos_generados', 10)
            ->where('estadisticas.valoraciones', 1)
            ->where(
                'estadisticas.reputacion_promedio',
                fn ($valor) => (float) $valor === 5.0
            )
            ->where(
                'estadisticas.tasa_resolucion',
                fn ($valor) => (float) $valor === 50.0
            )
        );
});

// 6. Filtros con una sola fecha.

test('el dashboard permite filtrar con una sola fecha', function () {
    $estudiante = User::factory()
        ->estudiante()
        ->create();

    crearSolicitudDashboard($estudiante, [
        'created_at' => '2026-11-20 12:00:00',
    ]);

    crearSolicitudDashboard($estudiante, [
        'created_at' => '2026-11-24 12:00:00',
    ]);

    $this->actingAs($this->admin)
        ->get(route('admin.dashboard', [
            'desde' => '2026-11-24',
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('estadisticas.solicitudes', 1)
            ->where('filtros.desde', '2026-11-24')
            ->where('filtros.hasta', null)
        );

    $this->get(route('admin.dashboard', [
        'hasta' => '2026-11-20',
    ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('estadisticas.solicitudes', 1)
            ->where('filtros.desde', null)
            ->where('filtros.hasta', '2026-11-20')
        );
});

// 7, 8 y 9. Validación de fechas.

test('el dashboard rechaza filtros de fechas invalidos', function (
    array $filtros,
    string $campo
) {
    $this->actingAs($this->admin)
        ->from(route('admin.dashboard'))
        ->get(route('admin.dashboard', $filtros))
        ->assertRedirect(route('admin.dashboard'))
        ->assertSessionHasErrors($campo);
})->with([
    'fecha inicial invalida' => [
        ['desde' => 'fecha incorrecta'],
        'desde',
    ],

    'fecha final invalida' => [
        ['hasta' => '2026-99-99'],
        'hasta',
    ],

    'rango invertido' => [
        [
            'desde' => '2026-11-30',
            'hasta' => '2026-11-01',
        ],
        'hasta',
    ],
]);

// 10. Protección contra estudiantes.

test('un estudiante no puede consultar el dashboard administrativo', function () {
    $estudiante = User::factory()
        ->estudiante()
        ->create();

    $this->actingAs($estudiante)
        ->get(route('admin.dashboard'))
        ->assertForbidden();
});

// 11. Protección contra invitados.

test('un invitado no puede consultar el dashboard administrativo', function () {
    $this->get(route('admin.dashboard'))
        ->assertRedirect(route('login'));
});
