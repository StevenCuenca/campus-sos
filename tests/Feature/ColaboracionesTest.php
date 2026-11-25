<?php

use App\Models\Colaboracion;
use App\Models\Solicitud;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    // Verificar que las pruebas utilicen SQLite en memoria.
    expect(config('database.default'))->toBe('sqlite');

    expect(config('database.connections.sqlite.database'))
        ->toBe(':memory:');

    // Crear tres estudiantes independientes.
    $this->propietario = User::factory()->create([
        'role' => 'estudiante',
    ]);

    $this->colaborador = User::factory()->create([
        'role' => 'estudiante',
    ]);

    $this->tercero = User::factory()->create([
        'role' => 'estudiante',
    ]);

    // Crear una solicitud activa.
    $this->solicitud = Solicitud::create([
        'user_id' => $this->propietario->id,
        'titulo' => 'Necesito un cargador USB',
        'descripcion' => 'Necesito un cargador tipo C.',
        'categoria' => 'tecnologia',
        'ubicacion' => 'Biblioteca',
        'urgencia' => 'media',
        'estado' => 'activa',
        'inicia_en' => now()->subHour(),
        'expira_en' => now()->addDay(),
    ]);
});

// PRUEBA 1: Ofrecer ayuda correctamente.
test('un estudiante puede ofrecer ayuda', function () {
    $this->actingAs($this->colaborador)
        ->post(route('colaboraciones.store', $this->solicitud), [
            'mensaje' => 'Puedo ayudarte.',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('colaboracions', [
        'solicitud_id' => $this->solicitud->id,
        'colaborador_id' => $this->colaborador->id,
        'estado' => 'pendiente',
        'mensaje' => 'Puedo ayudarte.',
    ]);
});

// PRUEBA 2: Impedir la autocolaboracion.
test('un estudiante no puede ayudar a su propia solicitud', function () {
    $this->actingAs($this->propietario)
        ->post(route('colaboraciones.store', $this->solicitud))
        ->assertSessionHasErrors('mensaje');

    $this->assertDatabaseCount('colaboracions', 0);
});

// PRUEBA 3: Impedir ofertas duplicadas.
test('un estudiante no puede ofrecer ayuda dos veces', function () {
    $this->actingAs($this->colaborador)
        ->post(route('colaboraciones.store', $this->solicitud))
        ->assertSessionHasNoErrors();

    $this->post(route('colaboraciones.store', $this->solicitud))
        ->assertSessionHasErrors('mensaje');

    $this->assertDatabaseCount('colaboracions', 1);
});

// PRUEBA 4: Impedir ayuda en solicitudes expiradas.
test('no se puede ofrecer ayuda a una solicitud expirada', function () {
    $this->solicitud->update([
        'inicia_en' => now()->subDays(2),
        'expira_en' => now()->subDay(),
    ]);

    $this->actingAs($this->colaborador)
        ->post(route('colaboraciones.store', $this->solicitud))
        ->assertSessionHasErrors('mensaje');

    $this->assertDatabaseCount('colaboracions', 0);
});

// PRUEBA 5: Impedir ayuda en solicitudes programadas.
test('no se puede ofrecer ayuda antes del inicio', function () {
    $this->solicitud->update([
        'inicia_en' => now()->addHour(),
        'expira_en' => now()->addDay(),
    ]);

    $this->actingAs($this->colaborador)
        ->post(route('colaboraciones.store', $this->solicitud))
        ->assertSessionHasErrors('mensaje');

    $this->assertDatabaseCount('colaboracions', 0);
});

// PRUEBA 6: Proteger la aceptacion.
test('un tercero no puede aceptar una colaboracion ajena', function () {
    $oferta = $this->solicitud->colaboraciones()->create([
        'colaborador_id' => $this->colaborador->id,
        'estado' => 'pendiente',
    ]);

    $this->actingAs($this->tercero)
        ->patch(route('colaboraciones.aceptar', $oferta))
        ->assertForbidden();

    expect($oferta->fresh()->estado)->toBe('pendiente');
});

// PRUEBA 7: Aceptar una oferta y rechazar las restantes.
test('el propietario solo puede seleccionar una colaboracion', function () {
    $primera = $this->solicitud->colaboraciones()->create([
        'colaborador_id' => $this->colaborador->id,
        'estado' => 'pendiente',
    ]);

    $segunda = $this->solicitud->colaboraciones()->create([
        'colaborador_id' => $this->tercero->id,
        'estado' => 'pendiente',
    ]);

    $this->actingAs($this->propietario)
        ->patch(route('colaboraciones.aceptar', $primera))
        ->assertSessionHasNoErrors();

    expect($primera->fresh()->estado)->toBe('aceptada');

    expect($primera->fresh()->aceptada_en)->not->toBeNull();

    expect($segunda->fresh()->estado)->toBe('rechazada');

    expect($this->solicitud->fresh()->estado)->toBe('en_proceso');

    $this->patch(route('colaboraciones.aceptar', $segunda))
        ->assertSessionHasErrors('colaboracion');

    expect($segunda->fresh()->estado)->toBe('rechazada');
});

// PRUEBA 8: Impedir nuevas ofertas despues de aceptar.
test('una solicitud con ayuda seleccionada no recibe nuevas ofertas', function () {
    $oferta = $this->solicitud->colaboraciones()->create([
        'colaborador_id' => $this->colaborador->id,
        'estado' => 'pendiente',
    ]);

    $this->actingAs($this->propietario)
        ->patch(route('colaboraciones.aceptar', $oferta))
        ->assertSessionHasNoErrors();

    $this->actingAs($this->tercero)
        ->post(route('colaboraciones.store', $this->solicitud))
        ->assertSessionHasErrors('mensaje');

    $this->assertDatabaseCount('colaboracions', 1);
});

// PRUEBA 9: Proteger la finalizacion.
test('solo el colaborador seleccionado puede completar la ayuda', function () {
    $this->solicitud->update([
        'estado' => 'en_proceso',
    ]);

    $oferta = $this->solicitud->colaboraciones()->create([
        'colaborador_id' => $this->colaborador->id,
        'estado' => 'aceptada',
        'aceptada_en' => now(),
    ]);

    $this->actingAs($this->tercero)
        ->patch(route('colaboraciones.completar', $oferta))
        ->assertForbidden();

    $this->actingAs($this->propietario)
        ->patch(route('colaboraciones.completar', $oferta))
        ->assertForbidden();

    expect($oferta->fresh()->estado)->toBe('aceptada');

    $this->actingAs($this->colaborador)
        ->patch(route('colaboraciones.completar', $oferta))
        ->assertSessionHasNoErrors();

    expect($oferta->fresh()->estado)->toBe('completada');

    expect($oferta->fresh()->completada_en)->not->toBeNull();

    expect($this->solicitud->fresh()->estado)->toBe('completada');
});

// PRUEBA 10: Impedir completar una oferta pendiente.
test('una oferta pendiente no puede marcarse como completada', function () {
    $oferta = $this->solicitud->colaboraciones()->create([
        'colaborador_id' => $this->colaborador->id,
        'estado' => 'pendiente',
    ]);

    $this->actingAs($this->colaborador)
        ->patch(route('colaboraciones.completar', $oferta))
        ->assertSessionHasErrors('colaboracion');

    expect($oferta->fresh()->estado)->toBe('pendiente');
});

// PRUEBA 11: Proteger la confirmacion.
test('solo el propietario puede confirmar la ayuda recibida', function () {
    $this->solicitud->update([
        'estado' => 'completada',
    ]);

    $oferta = $this->solicitud->colaboraciones()->create([
        'colaborador_id' => $this->colaborador->id,
        'estado' => 'completada',
        'aceptada_en' => now()->subHour(),
        'completada_en' => now(),
    ]);

    $this->actingAs($this->colaborador)
        ->patch(route('colaboraciones.confirmar', $oferta))
        ->assertForbidden();

    $this->actingAs($this->tercero)
        ->patch(route('colaboraciones.confirmar', $oferta))
        ->assertForbidden();

    expect($oferta->fresh()->estado)->toBe('completada');

    $this->actingAs($this->propietario)
        ->patch(route('colaboraciones.confirmar', $oferta))
        ->assertSessionHasNoErrors();

    expect($oferta->fresh()->estado)->toBe('confirmada');

    expect($oferta->fresh()->confirmada_en)->not->toBeNull();

    expect($this->solicitud->fresh()->estado)->toBe('confirmada');
});

// PRUEBA 12: Impedir confirmaciones anticipadas.
test('no se puede confirmar una ayuda que no ha sido completada', function () {
    $this->solicitud->update([
        'estado' => 'en_proceso',
    ]);

    $oferta = $this->solicitud->colaboraciones()->create([
        'colaborador_id' => $this->colaborador->id,
        'estado' => 'aceptada',
        'aceptada_en' => now(),
    ]);

    $this->actingAs($this->propietario)
        ->patch(route('colaboraciones.confirmar', $oferta))
        ->assertSessionHasErrors('colaboracion');

    expect($oferta->fresh()->estado)->toBe('aceptada');
});

// PRUEBA 13: Impedir confirmaciones duplicadas.
test('una colaboracion no puede confirmarse dos veces', function () {
    $this->solicitud->update([
        'estado' => 'completada',
    ]);

    $oferta = $this->solicitud->colaboraciones()->create([
        'colaborador_id' => $this->colaborador->id,
        'estado' => 'completada',
        'aceptada_en' => now()->subHour(),
        'completada_en' => now(),
    ]);

    $this->actingAs($this->propietario)
        ->patch(route('colaboraciones.confirmar', $oferta))
        ->assertSessionHasNoErrors();

    $fechaConfirmacion = $oferta->fresh()->confirmada_en;

    $this->travel(1)->minutes();

    $this->patch(route('colaboraciones.confirmar', $oferta))
        ->assertSessionHasErrors('colaboracion');

    expect($oferta->fresh()->confirmada_en->equalTo(
        $fechaConfirmacion
    ))->toBeTrue();

    $this->assertDatabaseCount('colaboracions', 1);
});

// PRUEBA 14: Proteger el historial confirmado.
test('una solicitud confirmada no puede editarse ni eliminarse', function () {
    $this->solicitud->update([
        'estado' => 'confirmada',
    ]);

    $this->solicitud->colaboraciones()->create([
        'colaborador_id' => $this->colaborador->id,
        'estado' => 'confirmada',
        'aceptada_en' => now()->subHours(2),
        'completada_en' => now()->subHour(),
        'confirmada_en' => now(),
    ]);

    $this->actingAs($this->propietario)
        ->get(route('solicitudes.edit', $this->solicitud))
        ->assertForbidden();

    $respuesta = $this->put(
        route('solicitudes.update', $this->solicitud),
        [
            'titulo' => 'Titulo modificado',
            'descripcion' => 'Descripcion modificada',
            'categoria' => 'tecnologia',
            'ubicacion' => 'Biblioteca',
            'urgencia' => 'alta',
            'inicia_en' => now()->subHour()->toDateTimeString(),
            'expira_en' => now()->addDay()->toDateTimeString(),
        ]
    );

    expect($respuesta->getStatusCode())->toBeIn([302, 403]);

    $respuesta = $this->delete(
        route('solicitudes.destroy', $this->solicitud)
    );

    expect($respuesta->getStatusCode())->toBeIn([302, 403]);

    $this->assertDatabaseHas('solicitudes', [
        'id' => $this->solicitud->id,
        'titulo' => 'Necesito un cargador USB',
        'estado' => 'confirmada',
    ]);

    $this->assertDatabaseHas('colaboracions', [
        'solicitud_id' => $this->solicitud->id,
        'estado' => 'confirmada',
    ]);
});

// PRUEBA 15: Verificar el ciclo completo y los puntos.
test('el ciclo completo genera diez puntos solamente al confirmar', function () {
    $this->actingAs($this->colaborador)
        ->post(route('colaboraciones.store', $this->solicitud), [
            'mensaje' => 'Tengo un cargador disponible.',
        ])
        ->assertSessionHasNoErrors();

    $oferta = Colaboracion::query()
        ->where('solicitud_id', $this->solicitud->id)
        ->firstOrFail();

    // Una oferta pendiente no genera puntos.
    $this->get(route('ranking'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Ranking/Index')
            ->where('misAyudas', 0)
            ->where('misPuntos', 0)
        );

    // El propietario acepta la ayuda.
    $this->actingAs($this->propietario)
        ->patch(route('colaboraciones.aceptar', $oferta))
        ->assertSessionHasNoErrors();

    // El colaborador completa la ayuda.
    $this->actingAs($this->colaborador)
        ->patch(route('colaboraciones.completar', $oferta))
        ->assertSessionHasNoErrors();

    // Una ayuda completada tampoco genera puntos.
    $this->get(route('ranking'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('misAyudas', 0)
            ->where('misPuntos', 0)
        );

    // El propietario confirma la ayuda.
    $this->actingAs($this->propietario)
        ->patch(route('colaboraciones.confirmar', $oferta))
        ->assertSessionHasNoErrors();

    // El colaborador recibe diez puntos.
    $this->actingAs($this->colaborador)
        ->get(route('ranking'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Ranking/Index')
            ->where('misAyudas', 1)
            ->where('misPuntos', 10)
        );

    // Intentar confirmar nuevamente.
    $this->actingAs($this->propietario)
        ->patch(route('colaboraciones.confirmar', $oferta))
        ->assertSessionHasErrors('colaboracion');

    // Los puntos no deben duplicarse.
    $this->actingAs($this->colaborador)
        ->get(route('ranking'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('misAyudas', 1)
            ->where('misPuntos', 10)
        );

    expect($oferta->fresh()->estado)->toBe('confirmada');

    expect($this->solicitud->fresh()->estado)->toBe('confirmada');
});
