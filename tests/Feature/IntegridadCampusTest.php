<?php

use App\Models\Colaboracion;
use App\Models\Facultad;
use App\Models\Solicitud;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function crearSolicitudIntegridad(
    User $propietario,
    string $estado = 'activa'
): Solicitud {
    return Solicitud::create([
        'user_id' => $propietario->id,
        'titulo' => 'Solicitud de prueba',
        'descripcion' => 'Necesito ayuda en el campus.',
        'categoria' => 'tecnologia',
        'ubicacion' => 'Biblioteca',
        'urgencia' => 'media',
        'estado' => $estado,
        'inicia_en' => now()->subHours(3),
        'expira_en' => now()->addDay(),
    ]);
}

function crearColaboracionIntegridad(
    Solicitud $solicitud,
    User $colaborador,
    string $estado = 'confirmada'
): Colaboracion {
    return $solicitud->colaboraciones()->create([
        'colaborador_id' => $colaborador->id,
        'mensaje' => 'Puedo ayudarte.',
        'estado' => $estado,

        'aceptada_en' => in_array($estado, [
            'aceptada',
            'completada',
            'confirmada',
        ], true) ? now()->subHours(2) : null,

        'completada_en' => in_array($estado, [
            'completada',
            'confirmada',
        ], true) ? now()->subHour() : null,

        'confirmada_en' => $estado === 'confirmada'
            ? now()
            : null,
    ]);
}

beforeEach(function () {
    expect(config('database.default'))->toBe('sqlite');

    expect(config('database.connections.sqlite.database'))
        ->toBe(':memory:');

    $this->ingenieria = Facultad::create([
        'nombre' => 'Ingenieria',
        'total_estudiantes' => 100,
    ]);

    $this->psicologia = Facultad::create([
        'nombre' => 'Psicologia',
        'total_estudiantes' => 200,
    ]);

    $this->medicina = Facultad::create([
        'nombre' => 'Medicina',
        'total_estudiantes' => 100,
    ]);

    $this->propietario = User::factory()->estudiante()->create([
        'facultad_id' => $this->medicina->id,
    ]);

    $this->colaboradorA = User::factory()->estudiante()->create([
        'facultad_id' => $this->ingenieria->id,
    ]);

    $this->colaboradorB = User::factory()->estudiante()->create([
        'facultad_id' => $this->psicologia->id,
    ]);
});

/*
|--------------------------------------------------------------------------
| PRUEBAS DEL RANKING
|--------------------------------------------------------------------------
*/

test('los puntos se distribuyen correctamente entre facultades', function () {
    $solicitud1 = crearSolicitudIntegridad(
        $this->propietario,
        'confirmada'
    );

    $solicitud2 = crearSolicitudIntegridad(
        $this->propietario,
        'confirmada'
    );

    $solicitud3 = crearSolicitudIntegridad(
        $this->propietario,
        'confirmada'
    );

    $solicitud4 = crearSolicitudIntegridad(
        $this->propietario
    );

    crearColaboracionIntegridad(
        $solicitud1,
        $this->colaboradorA
    );

    crearColaboracionIntegridad(
        $solicitud2,
        $this->colaboradorA
    );

    crearColaboracionIntegridad(
        $solicitud3,
        $this->colaboradorB
    );

    crearColaboracionIntegridad(
        $solicitud4,
        $this->colaboradorB,
        'pendiente'
    );

    // Un estudiante adicional que todavia no ha colaborado.
    User::factory()->estudiante()->create([
        'facultad_id' => $this->ingenieria->id,
    ]);

    // Los administradores no cuentan como participantes.
    User::factory()->administrador()->create([
        'facultad_id' => $this->ingenieria->id,
    ]);

    $this->actingAs($this->colaboradorA)
        ->get(route('ranking'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Ranking/Index')
            ->has('facultades', 3)

            ->where('facultades.0.id', $this->ingenieria->id)
            ->where('facultades.0.posicion', 1)
            ->where('facultades.0.puntos', 20)
            ->where('facultades.0.ayudas_confirmadas', 2)
            ->where('facultades.0.colaboradores_activos', 1)
            ->where('facultades.0.participantes', 2)

            ->where(
                'facultades.0.indice_colaboracion',
                fn ($valor) => (float) $valor === 50.0
            )

            ->where('facultades.1.id', $this->psicologia->id)
            ->where('facultades.1.posicion', 2)
            ->where('facultades.1.puntos', 10)

            ->where('facultades.2.id', $this->medicina->id)
            ->where('facultades.2.posicion', 3)
            ->where('facultades.2.puntos', 0)

            ->where('totalParticipantes', 4)
            ->where('totalAyudas', 3)
            ->where('totalPuntos', 30)
            ->where('totalColaboradores', 2)

            ->where('misAyudas', 2)
            ->where('misPuntos', 20)
            ->where('puntosPorAyuda', 10)
        );
});

test('las facultades empatadas comparten posicion', function () {
    $solicitud1 = crearSolicitudIntegridad(
        $this->propietario,
        'confirmada'
    );

    $solicitud2 = crearSolicitudIntegridad(
        $this->propietario,
        'confirmada'
    );

    crearColaboracionIntegridad(
        $solicitud1,
        $this->colaboradorA
    );

    crearColaboracionIntegridad(
        $solicitud2,
        $this->colaboradorB
    );

    $this->actingAs($this->colaboradorA)
        ->get(route('ranking'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Ranking/Index')
            ->where('facultades.0.nombre', 'Ingenieria')
            ->where('facultades.0.posicion', 1)
            ->where('facultades.0.puntos', 10)
            ->where('facultades.1.nombre', 'Psicologia')
            ->where('facultades.1.posicion', 1)
            ->where('facultades.1.puntos', 10)
            ->where('facultades.2.posicion', 3)
            ->where('facultades.2.puntos', 0)
        );
});

test('un estudiante sin facultad conserva sus puntos personales', function () {
    $estudiante = User::factory()->estudiante()->create([
        'facultad_id' => null,
    ]);

    $solicitud = crearSolicitudIntegridad(
        $this->propietario,
        'confirmada'
    );

    crearColaboracionIntegridad(
        $solicitud,
        $estudiante
    );

    $this->actingAs($estudiante)
        ->get(route('ranking'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Ranking/Index')
            ->where('misAyudas', 1)
            ->where('misPuntos', 10)
            ->where('totalAyudas', 0)
            ->where('totalPuntos', 0)
            ->where('totalColaboradores', 0)
        );
});

/*
|--------------------------------------------------------------------------
| PROTECCION DEL HISTORIAL
|--------------------------------------------------------------------------
*/

test('un solicitante con ayuda confirmada no puede eliminar su cuenta', function () {
    $solicitud = crearSolicitudIntegridad(
        $this->propietario,
        'confirmada'
    );

    $colaboracion = crearColaboracionIntegridad(
        $solicitud,
        $this->colaboradorA
    );

    $this->actingAs($this->propietario)
        ->from(route('profile.edit'))
        ->delete(route('profile.destroy'), [
            'password' => 'password',
        ])
        ->assertSessionHasErrors('password')
        ->assertRedirect(route('profile.edit'));

    $this->assertAuthenticatedAs($this->propietario);

    expect($this->propietario->fresh())->not->toBeNull();
    expect($solicitud->fresh())->not->toBeNull();
    expect($colaboracion->fresh()->estado)->toBe('confirmada');
});

test('un colaborador con ayuda confirmada no puede eliminar su cuenta', function () {
    $solicitud = crearSolicitudIntegridad(
        $this->propietario,
        'confirmada'
    );

    $colaboracion = crearColaboracionIntegridad(
        $solicitud,
        $this->colaboradorA
    );

    $this->actingAs($this->colaboradorA)
        ->from(route('profile.edit'))
        ->delete(route('profile.destroy'), [
            'password' => 'password',
        ])
        ->assertSessionHasErrors('password')
        ->assertRedirect(route('profile.edit'));

    $this->assertAuthenticatedAs($this->colaboradorA);

    expect($this->colaboradorA->fresh())->not->toBeNull();
    expect($colaboracion->fresh()->estado)->toBe('confirmada');

    $this->get(route('ranking'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('misPuntos', 10)
        );
});

test('un colaborador con una oferta pendiente no puede eliminar su cuenta', function () {
    $solicitud = crearSolicitudIntegridad(
        $this->propietario
    );

    $colaboracion = crearColaboracionIntegridad(
        $solicitud,
        $this->colaboradorA,
        'pendiente'
    );

    $this->actingAs($this->colaboradorA)
        ->from(route('profile.edit'))
        ->delete(route('profile.destroy'), [
            'password' => 'password',
        ])
        ->assertSessionHasErrors('password');

    $this->assertAuthenticatedAs($this->colaboradorA);

    expect($this->colaboradorA->fresh())->not->toBeNull();
    expect($colaboracion->fresh()->estado)->toBe('pendiente');
});

/*
|--------------------------------------------------------------------------
| SEGURIDAD Y AUTORIZACION
|--------------------------------------------------------------------------
*/

test('un estudiante no puede modificar su rol ni facultad desde el perfil', function () {
    $this->actingAs($this->colaboradorA)
        ->patch(route('profile.update'), [
            'name' => 'Nombre actualizado',
            'email' => $this->colaboradorA->email,
            'role' => 'admin',
            'facultad_id' => $this->psicologia->id,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'));

    $usuario = $this->colaboradorA->fresh();

    expect($usuario->name)->toBe('Nombre actualizado');
    expect($usuario->role)->toBe('estudiante');
    expect($usuario->facultad_id)->toBe($this->ingenieria->id);

    $this->get(route('admin.dashboard'))
        ->assertForbidden();
});

test('un administrador no puede ejecutar acciones de colaboracion', function () {
    $admin = User::factory()->administrador()->create();

    $solicitud = crearSolicitudIntegridad(
        $this->propietario
    );

    $colaboracion = crearColaboracionIntegridad(
        $solicitud,
        $this->colaboradorA,
        'pendiente'
    );

    $this->actingAs($admin);

    $this->post(
        route('colaboraciones.store', $solicitud),
        ['mensaje' => 'Oferta no autorizada']
    )->assertForbidden();

    $this->patch(
        route('colaboraciones.aceptar', $colaboracion)
    )->assertForbidden();

    $this->patch(
        route('colaboraciones.completar', $colaboracion)
    )->assertForbidden();

    $this->patch(
        route('colaboraciones.confirmar', $colaboracion)
    )->assertForbidden();

    $this->assertDatabaseCount('colaboracions', 1);

    expect($colaboracion->fresh()->estado)->toBe('pendiente');
    expect($solicitud->fresh()->estado)->toBe('activa');
});

test('un invitado no puede ejecutar acciones de colaboracion', function () {
    $solicitud = crearSolicitudIntegridad(
        $this->propietario
    );

    $colaboracion = crearColaboracionIntegridad(
        $solicitud,
        $this->colaboradorA,
        'pendiente'
    );

    $this->post(
        route('colaboraciones.store', $solicitud)
    )->assertRedirect(route('login'));

    $this->patch(
        route('colaboraciones.aceptar', $colaboracion)
    )->assertRedirect(route('login'));

    $this->patch(
        route('colaboraciones.completar', $colaboracion)
    )->assertRedirect(route('login'));

    $this->patch(
        route('colaboraciones.confirmar', $colaboracion)
    )->assertRedirect(route('login'));

    $this->assertDatabaseCount('colaboracions', 1);

    expect($colaboracion->fresh()->estado)->toBe('pendiente');
});

/*
|--------------------------------------------------------------------------
| ESTADISTICAS DEL DASHBOARD
|--------------------------------------------------------------------------
*/

test('el dashboard muestra estadisticas reales de solicitudes y ayudas', function () {
    // Solicitud propia que ya fue confirmada.
    $solicitudPropia = crearSolicitudIntegridad(
        $this->colaboradorA,
        'confirmada'
    );

    crearColaboracionIntegridad(
        $solicitudPropia,
        $this->colaboradorB
    );

    // Ayuda confirmada realizada por el usuario.
    $solicitudAjena = crearSolicitudIntegridad(
        $this->propietario,
        'confirmada'
    );

    crearColaboracionIntegridad(
        $solicitudAjena,
        $this->colaboradorA
    );

    // Oferta pendiente que todavia no genera puntos.
    $solicitudPendiente = crearSolicitudIntegridad(
        $this->propietario
    );

    crearColaboracionIntegridad(
        $solicitudPendiente,
        $this->colaboradorA,
        'pendiente'
    );

    $this->actingAs($this->colaboradorA)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('estadisticas.total', 1)
            ->where('estadisticas.activas', 0)
            ->where('estadisticas.programadas', 0)
            ->where('estadisticas.expiradas', 0)
            ->where('estadisticas.en_proceso', 0)
            ->where('estadisticas.completadas', 0)
            ->where('estadisticas.confirmadas', 1)
            ->where('estadisticas.colaboraciones', 2)
            ->where('estadisticas.ayudas_confirmadas', 1)
            ->where('estadisticas.puntos', 10)
            ->has('recientes', 1)
            ->where('recientes.0.estado', 'confirmada')
        );
});
