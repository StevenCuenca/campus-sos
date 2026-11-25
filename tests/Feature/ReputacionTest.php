<?php

use App\Models\Colaboracion;
use App\Models\Solicitud;
use App\Models\User;
use App\Models\ValoracionColaboracion;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->solicitante = User::factory()->estudiante()->create();
    $this->colaborador = User::factory()->estudiante()->create();
    $this->tercero = User::factory()->estudiante()->create();

    $this->solicitud = Solicitud::create([
        'user_id' => $this->solicitante->id,
        'titulo' => 'Necesito ayuda con Java',
        'descripcion' => 'Necesito comprender clases y objetos.',
        'categoria' => 'Tecnología',
        'ubicacion' => 'Biblioteca',
        'urgencia' => 'media',
        'estado' => 'confirmada',
        'inicia_en' => now()->subHour(),
        'expira_en' => now()->addDay(),
    ]);

    $this->colaboracion = Colaboracion::create([
        'solicitud_id' => $this->solicitud->id,
        'colaborador_id' => $this->colaborador->id,
        'estado' => 'confirmada',
        'mensaje' => 'Puedo ayudarte con Java.',
        'aceptada_en' => now()->subMinutes(30),
        'completada_en' => now()->subMinutes(15),
        'confirmada_en' => now(),
    ]);

    $this->url = route(
        'colaboraciones.valoraciones.store',
        $this->colaboracion
    );
});

test('el solicitante puede valorar una ayuda confirmada', function () {
    $this->actingAs($this->solicitante)
        ->from('/solicitudes')
        ->post($this->url, [
            'puntuacion' => 5,
            'comentario' => 'Excelente explicación.',
        ])
        ->assertRedirect('/solicitudes')
        ->assertSessionHasNoErrors();

    $valoracion = $this->colaboracion
        ->valoracion()
        ->firstOrFail();

    expect((int) $valoracion->puntuacion)->toBe(5)
        ->and($valoracion->comentario)
        ->toBe('Excelente explicación.');

    expect(ValoracionColaboracion::count())->toBe(1);
});

test('el comentario de una valoracion es opcional', function () {
    $this->actingAs($this->solicitante)
        ->from('/solicitudes')
        ->post($this->url, [
            'puntuacion' => 4,
        ])
        ->assertRedirect('/solicitudes')
        ->assertSessionHasNoErrors();

    $valoracion = $this->colaboracion
        ->valoracion()
        ->firstOrFail();

    expect((int) $valoracion->puntuacion)->toBe(4)
        ->and($valoracion->comentario)->toBeNull();
});

test('el colaborador no puede calificarse a si mismo', function () {
    $this->actingAs($this->colaborador)
        ->post($this->url, [
            'puntuacion' => 5,
        ])
        ->assertForbidden();

    expect(ValoracionColaboracion::count())->toBe(0);
});

test('un tercero no puede valorar una colaboracion ajena', function () {
    $this->actingAs($this->tercero)
        ->post($this->url, [
            'puntuacion' => 5,
        ])
        ->assertForbidden();

    expect(ValoracionColaboracion::count())->toBe(0);
});

test('no se pueden valorar colaboraciones en estados invalidos', function (
    string $estado
) {
    $this->colaboracion->update([
        'estado' => $estado,
        'confirmada_en' => null,
    ]);

    $this->solicitud->update([
        'estado' => match ($estado) {
            'aceptada', 'en_proceso' => 'en_proceso',
            'completada' => 'completada',
            default => 'activa',
        },
    ]);

    $this->actingAs($this->solicitante)
        ->from('/solicitudes')
        ->post($this->url, [
            'puntuacion' => 5,
        ])
        ->assertSessionHasErrors();

    expect(ValoracionColaboracion::count())->toBe(0);
})->with([
    'pendiente',
    'rechazada',
    'aceptada',
    'en_proceso',
    'completada',
    'cancelada',
]);

test('una colaboracion sin fecha de confirmacion no puede valorarse', function () {
    $this->colaboracion->update([
        'confirmada_en' => null,
    ]);

    $this->actingAs($this->solicitante)
        ->from('/solicitudes')
        ->post($this->url, [
            'puntuacion' => 5,
        ])
        ->assertSessionHasErrors();

    expect(ValoracionColaboracion::count())->toBe(0);
});

test('la puntuacion debe ser un entero entre uno y cinco', function (
    mixed $puntuacion
) {
    $this->actingAs($this->solicitante)
        ->from('/solicitudes')
        ->post($this->url, [
            'puntuacion' => $puntuacion,
        ])
        ->assertSessionHasErrors('puntuacion');

    expect(ValoracionColaboracion::count())->toBe(0);
})->with([
    'nula' => [null],
    'cero' => [0],
    'negativa' => [-1],
    'superior al limite' => [6],
    'decimal' => [2.5],
    'texto' => ['excelente'],
]);

test('el comentario no puede superar quinientos caracteres', function () {
    $this->actingAs($this->solicitante)
        ->from('/solicitudes')
        ->post($this->url, [
            'puntuacion' => 5,
            'comentario' => str_repeat('a', 501),
        ])
        ->assertSessionHasErrors('comentario');

    expect(ValoracionColaboracion::count())->toBe(0);
});

test('una colaboracion no puede valorarse dos veces', function () {
    $this->actingAs($this->solicitante)
        ->from('/solicitudes')
        ->post($this->url, [
            'puntuacion' => 5,
            'comentario' => 'Valoración original.',
        ])
        ->assertSessionHasNoErrors();

    $this->post($this->url, [
        'puntuacion' => 1,
        'comentario' => 'Intento de modificación.',
    ])->assertSessionHasErrors();

    expect(ValoracionColaboracion::count())->toBe(1);

    $valoracion = $this->colaboracion
        ->valoracion()
        ->firstOrFail();

    expect((int) $valoracion->puntuacion)->toBe(5)
        ->and($valoracion->comentario)
        ->toBe('Valoración original.');
});

test('el colaborador recibe una sola notificacion de valoracion', function () {
    $this->actingAs($this->solicitante)
        ->from('/solicitudes')
        ->post($this->url, [
            'puntuacion' => 5,
        ])
        ->assertSessionHasNoErrors();

    $notificacion = $this->colaborador
        ->notifications()
        ->firstOrFail();

    expect($notificacion->data['tipo'])
        ->toBe('valoracion_recibida')
        ->and($notificacion->data['colaboracion_id'])
        ->toBe($this->colaboracion->id)
        ->and($notificacion->data['url'])
        ->toBe('/colaboraciones')
        ->and($notificacion->read_at)
        ->toBeNull();

    $this->post($this->url, [
        'puntuacion' => 3,
    ])->assertSessionHasErrors();

    expect($this->colaborador->notifications()->count())
        ->toBe(1);

    expect($this->tercero->notifications()->count())
        ->toBe(0);

    expect($this->solicitante->notifications()->count())
        ->toBe(0);
});

test('los participantes pueden consultar la valoracion publicada', function () {
    $this->actingAs($this->solicitante)
        ->from('/solicitudes')
        ->post($this->url, [
            'puntuacion' => 5,
            'comentario' => 'Muy buena ayuda.',
        ])
        ->assertSessionHasNoErrors();

    $this->get('/solicitudes')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Solicitudes/Index')
            ->where(
                'solicitudes.0.colaboraciones.0.valoracion.puntuacion',
                5
            )
            ->where(
                'solicitudes.0.colaboraciones.0.valoracion.comentario',
                'Muy buena ayuda.'
            )
        );

    $this->actingAs($this->colaborador)
        ->get('/colaboraciones')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Colaboraciones/Index')
            ->where(
                'colaboraciones.0.valoracion.puntuacion',
                5
            )
            ->where(
                'colaboraciones.0.valoracion.comentario',
                'Muy buena ayuda.'
            )
        );
});

test('un estudiante sin valoraciones no tiene promedio de reputacion', function () {
    $this->actingAs($this->solicitante)
        ->get('/solicitudes')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Solicitudes/Index')
            ->where(
                'solicitudes.0.colaboraciones.0.reputacion_promedio',
                null
            )
            ->where(
                'solicitudes.0.colaboraciones.0.reputacion_total',
                0
            )
        );
});

test('la reputacion calcula el promedio real sin exponer comentarios privados', function () {
    $this->actingAs($this->solicitante)
        ->from('/solicitudes')
        ->post($this->url, [
            'puntuacion' => 5,
            'comentario' => 'Comentario privado numero uno.',
        ])
        ->assertSessionHasNoErrors();

    $segundoSolicitante = User::factory()
        ->estudiante()
        ->create();

    $segundaSolicitud = Solicitud::create([
        'user_id' => $segundoSolicitante->id,
        'titulo' => 'Ayuda con bases de datos',
        'descripcion' => 'Necesito aprender SQL.',
        'categoria' => 'Tecnología',
        'ubicacion' => 'Biblioteca',
        'urgencia' => 'media',
        'estado' => 'confirmada',
        'inicia_en' => now()->subHour(),
        'expira_en' => now()->addDay(),
    ]);

    $segundaColaboracion = Colaboracion::create([
        'solicitud_id' => $segundaSolicitud->id,
        'colaborador_id' => $this->colaborador->id,
        'estado' => 'confirmada',
        'aceptada_en' => now()->subMinutes(30),
        'completada_en' => now()->subMinutes(15),
        'confirmada_en' => now(),
    ]);

    $this->actingAs($segundoSolicitante)
        ->from('/solicitudes')
        ->post(
            route(
                'colaboraciones.valoraciones.store',
                $segundaColaboracion
            ),
            [
                'puntuacion' => 4,
                'comentario' => 'Comentario privado numero dos.',
            ]
        )
        ->assertSessionHasNoErrors();

    $terceraSolicitud = Solicitud::create([
        'user_id' => $this->tercero->id,
        'titulo' => 'Necesito ayuda con programación',
        'descripcion' => 'Necesito resolver un ejercicio.',
        'categoria' => 'Tecnología',
        'ubicacion' => 'Laboratorio',
        'urgencia' => 'media',
        'estado' => 'activa',
        'inicia_en' => now()->subHour(),
        'expira_en' => now()->addDay(),
    ]);

    Colaboracion::create([
        'solicitud_id' => $terceraSolicitud->id,
        'colaborador_id' => $this->colaborador->id,
        'estado' => 'pendiente',
        'mensaje' => 'Puedo ayudarte.',
    ]);

    $this->actingAs($this->tercero)
        ->get('/solicitudes')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Solicitudes/Index')
            ->has('solicitudes', 1)
            ->where(
                'solicitudes.0.colaboraciones.0.reputacion_promedio',
                4.5
            )
            ->where(
                'solicitudes.0.colaboraciones.0.reputacion_total',
                2
            )
            ->where(
                'solicitudes.0.colaboraciones.0.valoracion',
                null
            )
        )
        ->assertDontSee('Comentario privado numero uno.')
        ->assertDontSee('Comentario privado numero dos.');

    expect(ValoracionColaboracion::count())->toBe(2);
});

test('publicar una valoracion no genera puntos adicionales', function () {
    $this->actingAs($this->solicitante)
        ->from('/solicitudes')
        ->post($this->url, [
            'puntuacion' => 5,
        ])
        ->assertSessionHasNoErrors();

    $this->actingAs($this->colaborador)
        ->get('/dashboard')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('estadisticas.ayudas_confirmadas', 1)
            ->where('estadisticas.puntos', 10)
        );
});

test('los administradores no pueden publicar valoraciones', function () {
    $administrador = User::factory()
        ->administrador()
        ->create();

    $this->actingAs($administrador)
        ->post($this->url, [
            'puntuacion' => 5,
        ])
        ->assertForbidden();

    expect(ValoracionColaboracion::count())->toBe(0);
});

test('los invitados no pueden publicar valoraciones', function () {
    $this->post($this->url, [
        'puntuacion' => 5,
    ])->assertRedirect(route('login'));

    expect(ValoracionColaboracion::count())->toBe(0);
});
