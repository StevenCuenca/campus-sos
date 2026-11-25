<?php

use App\Models\Colaboracion;
use App\Models\Solicitud;
use App\Models\User;

beforeEach(function () {
    expect(config('database.default'))->toBe('sqlite');

    expect(config('database.connections.sqlite.database'))
        ->toBe(':memory:');

    $this->propietario = User::factory()
        ->estudiante()
        ->create();

    $this->colaborador = User::factory()
        ->estudiante()
        ->create();

    $this->tercero = User::factory()
        ->estudiante()
        ->create();

    $this->solicitud = Solicitud::create([
        'user_id' => $this->propietario->id,
        'titulo' => 'Necesito un cargador USB',
        'descripcion' => 'Necesito ayuda en la biblioteca.',
        'categoria' => 'tecnologia',
        'ubicacion' => 'Biblioteca',
        'urgencia' => 'media',
        'estado' => 'activa',
        'inicia_en' => now()->subHour(),
        'expira_en' => now()->addDay(),
    ]);
});

test('una nueva oferta notifica al propietario', function () {
    $this->actingAs($this->colaborador)
        ->post(route('colaboraciones.store', $this->solicitud))
        ->assertSessionHasNoErrors();

    $notificacion = $this->propietario
        ->notifications()
        ->firstOrFail();

    expect($notificacion->data['tipo'])
        ->toBe('nueva_oferta');

    expect($notificacion->data['solicitud_id'])
        ->toBe($this->solicitud->id);

    expect($notificacion->data['url'])
        ->toBe('/solicitudes');

    expect($notificacion->read_at)->toBeNull();

    expect($this->colaborador->notifications()->count())
        ->toBe(0);

    $this->assertDatabaseCount('notifications', 1);
});

test('una oferta duplicada no genera otra notificacion', function () {
    $this->actingAs($this->colaborador)
        ->post(route('colaboraciones.store', $this->solicitud))
        ->assertSessionHasNoErrors();

    $this->post(route('colaboraciones.store', $this->solicitud))
        ->assertSessionHasErrors('mensaje');

    $this->assertDatabaseCount('notifications', 1);
});

test('aceptar una oferta notifica a los colaboradores correspondientes', function () {
    $ofertaA = $this->solicitud->colaboraciones()->create([
        'colaborador_id' => $this->colaborador->id,
        'estado' => 'pendiente',
    ]);

    $ofertaB = $this->solicitud->colaboraciones()->create([
        'colaborador_id' => $this->tercero->id,
        'estado' => 'pendiente',
    ]);

    $this->actingAs($this->propietario)
        ->patch(route('colaboraciones.aceptar', $ofertaA))
        ->assertSessionHasNoErrors();

    $notificacionA = $this->colaborador
        ->notifications()
        ->firstOrFail();

    $notificacionB = $this->tercero
        ->notifications()
        ->firstOrFail();

    expect($notificacionA->data['tipo'])
        ->toBe('oferta_aceptada');

    expect($notificacionB->data['tipo'])
        ->toBe('oferta_rechazada');

    expect($notificacionB->data['colaboracion_id'])
        ->toBe($ofertaB->id);

    expect($ofertaA->fresh()->estado)
        ->toBe('aceptada');

    expect($ofertaB->fresh()->estado)
        ->toBe('rechazada');

    $this->assertDatabaseCount('notifications', 2);
});

test('completar una ayuda notifica al solicitante', function () {
    $this->solicitud->update([
        'estado' => 'en_proceso',
    ]);

    $oferta = $this->solicitud->colaboraciones()->create([
        'colaborador_id' => $this->colaborador->id,
        'estado' => 'aceptada',
        'aceptada_en' => now(),
    ]);

    $this->actingAs($this->colaborador)
        ->patch(route('colaboraciones.completar', $oferta))
        ->assertSessionHasNoErrors();

    $notificacion = $this->propietario
        ->notifications()
        ->firstOrFail();

    expect($notificacion->data['tipo'])
        ->toBe('ayuda_completada');

    $this->assertDatabaseCount('notifications', 1);
});

test('confirmar una ayuda genera una sola notificacion de puntos', function () {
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

    $notificacion = $this->colaborador
        ->notifications()
        ->firstOrFail();

    expect($notificacion->data['tipo'])
        ->toBe('ayuda_confirmada');

    expect($notificacion->data['mensaje'])
        ->toContain('10 puntos');

    $this->patch(route('colaboraciones.confirmar', $oferta))
        ->assertSessionHasErrors('colaboracion');

    $this->assertDatabaseCount('notifications', 1);
});

test('una accion no autorizada no genera notificaciones', function () {
    $oferta = $this->solicitud->colaboraciones()->create([
        'colaborador_id' => $this->colaborador->id,
        'estado' => 'pendiente',
    ]);

    $this->actingAs($this->tercero)
        ->patch(route('colaboraciones.aceptar', $oferta))
        ->assertForbidden();

    $this->assertDatabaseCount('notifications', 0);

    expect($oferta->fresh()->estado)
        ->toBe('pendiente');
});
