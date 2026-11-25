<?php

use App\Models\User;
use App\Notifications\ActividadColaboracion;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->estudiante = User::factory()
        ->estudiante()
        ->create();

    $this->otroEstudiante = User::factory()
        ->estudiante()
        ->create();

    $this->estudiante->notify(
        new ActividadColaboracion(
            'nueva_oferta',
            'Ayuda con programación',
            'Estudiante de prueba',
            1,
            1
        )
    );

    $this->estudiante->notify(
        new ActividadColaboracion(
            'ayuda_confirmada',
            'Ayuda con matemáticas',
            'Estudiante de prueba',
            2,
            2
        )
    );

    $this->otroEstudiante->notify(
        new ActividadColaboracion(
            'oferta_aceptada',
            'Solicitud privada',
            'Otro estudiante',
            3,
            3
        )
    );

    $this->primera = $this->estudiante
        ->notifications()
        ->get()
        ->firstWhere('data.tipo', 'nueva_oferta');

    $this->segunda = $this->estudiante
        ->notifications()
        ->get()
        ->firstWhere('data.tipo', 'ayuda_confirmada');

    $this->notificacionAjena = $this->otroEstudiante
        ->notifications()
        ->firstOrFail();
});

test('el estudiante solo puede consultar sus propias notificaciones', function () {
    $this->actingAs($this->estudiante)
        ->get(route('notificaciones.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Notificaciones/Index')
            ->has('notificaciones.data', 2)
            ->where('total', 2)
            ->where('sinLeer', 2)
            ->where('notificacionesSinLeer', 2)
        );
});

test('los filtros distinguen notificaciones leidas y pendientes', function () {
    $this->primera->markAsRead();

    $this->actingAs($this->estudiante)
        ->get(route('notificaciones.index', [
            'filtro' => 'sin_leer',
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('notificaciones.data', 1)
            ->where('notificaciones.data.0.id', $this->segunda->id)
            ->where('notificaciones.data.0.leida', false)
            ->where('sinLeer', 1)
        );

    $this->get(route('notificaciones.index', [
        'filtro' => 'leidas',
    ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('notificaciones.data', 1)
            ->where('notificaciones.data.0.id', $this->primera->id)
            ->where('notificaciones.data.0.leida', true)
        );
});

test('el estudiante puede marcar una notificacion propia como leida', function () {
    $this->actingAs($this->estudiante)
        ->from('/notificaciones')
        ->patch(route('notificaciones.leer', $this->primera->id))
        ->assertRedirect('/notificaciones');

    expect($this->primera->fresh()->read_at)
        ->not->toBeNull();

    expect($this->segunda->fresh()->read_at)
        ->toBeNull();

    expect($this->estudiante->unreadNotifications()->count())
        ->toBe(1);
});

test('el estudiante no puede modificar notificaciones ajenas', function () {
    $this->actingAs($this->estudiante)
        ->patch(route(
            'notificaciones.leer',
            $this->notificacionAjena->id
        ))
        ->assertNotFound();

    expect($this->notificacionAjena->fresh()->read_at)
        ->toBeNull();
});

test('marcar todas como leidas solo afecta al usuario autenticado', function () {
    $this->actingAs($this->estudiante)
        ->from('/notificaciones')
        ->patch(route('notificaciones.leer-todas'))
        ->assertRedirect('/notificaciones');

    expect($this->estudiante->unreadNotifications()->count())
        ->toBe(0);

    expect($this->estudiante->notifications()->count())
        ->toBe(2);

    expect($this->otroEstudiante->unreadNotifications()->count())
        ->toBe(1);

    expect($this->notificacionAjena->fresh()->read_at)
        ->toBeNull();
});

test('el historial de notificaciones utiliza paginacion', function () {
    for ($i = 0; $i < 19; $i++) {
        $this->estudiante->notify(
            new ActividadColaboracion(
                'nueva_oferta',
                'Solicitud de prueba',
                'Estudiante de prueba',
                1,
                1
            )
        );
    }

    $this->actingAs($this->estudiante)
        ->get(route('notificaciones.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('notificaciones.data', 20)
            ->where('notificaciones.total', 21)
            ->where('notificaciones.last_page', 2)
        );

    $this->get(route('notificaciones.index', [
        'page' => 2,
    ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('notificaciones.data', 1)
            ->where('notificaciones.current_page', 2)
        );
});

test('invitados y administradores no pueden acceder a las notificaciones estudiantiles', function () {
    $this->get(route('notificaciones.index'))
        ->assertRedirect(route('login'));

    $this->patch(route('notificaciones.leer', $this->primera->id))
        ->assertRedirect(route('login'));

    $this->patch(route('notificaciones.leer-todas'))
        ->assertRedirect(route('login'));

    $admin = User::factory()
        ->administrador()
        ->create();

    $this->actingAs($admin)
        ->get(route('notificaciones.index'))
        ->assertForbidden();

    $this->patch(route('notificaciones.leer', $this->primera->id))
        ->assertForbidden();

    $this->patch(route('notificaciones.leer-todas'))
        ->assertForbidden();
});
