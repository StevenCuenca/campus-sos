<?php

use App\Models\Colaboracion;
use App\Models\MensajeColaboracion;
use App\Models\Solicitud;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->solicitante = User::factory()->estudiante()->create();

    $this->colaborador = User::factory()->estudiante()->create();

    $this->tercero = User::factory()->estudiante()->create();

    $this->solicitud = Solicitud::query()->create([
        'user_id' => $this->solicitante->id,
        'titulo' => 'Necesito ayuda con programación',
        'descripcion' => 'Necesito resolver ejercicios de programación.',
        'categoria' => 'Tecnología',
        'ubicacion' => 'Biblioteca',
        'urgencia' => 'media',
        'estado' => 'en_proceso',
        'inicia_en' => now()->subHour(),
        'expira_en' => now()->addDay(),
    ]);

    $this->colaboracion = Colaboracion::query()->create([
        'solicitud_id' => $this->solicitud->id,
        'colaborador_id' => $this->colaborador->id,
        'estado' => 'aceptada',
        'aceptada_en' => now(),
    ]);

    $this->url = "/colaboraciones/{$this->colaboracion->id}/mensajes";
});

test('el solicitante puede enviar mensajes', function () {
    $this->actingAs($this->solicitante)
        ->post($this->url, [
            'contenido' => 'Hola, necesito ayuda.',
        ])
        ->assertRedirect($this->url);

    $this->assertDatabaseHas('mensajes_colaboracion', [
        'colaboracion_id' => $this->colaboracion->id,
        'remitente_id' => $this->solicitante->id,
        'contenido' => 'Hola, necesito ayuda.',
    ]);
});

test('el colaborador puede responder mensajes', function () {
    $this->actingAs($this->colaborador)
        ->post($this->url, [
            'contenido' => 'Claro, puedo ayudarte.',
        ])
        ->assertRedirect($this->url);

    $this->assertDatabaseHas('mensajes_colaboracion', [
        'colaboracion_id' => $this->colaboracion->id,
        'remitente_id' => $this->colaborador->id,
        'contenido' => 'Claro, puedo ayudarte.',
    ]);
});

test('los participantes pueden consultar su conversacion', function () {
    MensajeColaboracion::query()->create([
        'colaboracion_id' => $this->colaboracion->id,
        'remitente_id' => $this->solicitante->id,
        'contenido' => 'Primer mensaje',
    ]);

    $this->actingAs($this->solicitante)
        ->get($this->url)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Mensajes/Index')
            ->where('participante.id', $this->colaborador->id)
            ->where('es_solicitante', true)
            ->where('puede_enviar', true)
            ->has('mensajes.data', 1)
            ->where('mensajes.data.0.es_propio', true)
        );

    $this->actingAs($this->colaborador)
        ->get($this->url)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Mensajes/Index')
            ->where('participante.id', $this->solicitante->id)
            ->where('es_solicitante', false)
            ->where('mensajes.data.0.es_propio', false)
        );
});

test('un tercero no puede leer ni enviar mensajes ajenos', function () {
    $this->actingAs($this->tercero)
        ->get($this->url)
        ->assertForbidden();

    $this->post($this->url, [
        'contenido' => 'Mensaje no autorizado',
    ])->assertForbidden();

    $this->assertDatabaseCount('mensajes_colaboracion', 0);
});

test('un administrador no puede acceder a conversaciones privadas', function () {
    $admin = User::factory()->administrador()->create();

    $this->actingAs($admin)
        ->get($this->url)
        ->assertForbidden();

    $this->post($this->url, [
        'contenido' => 'Mensaje no autorizado',
    ])->assertForbidden();
});

test('un invitado no puede acceder a la mensajeria', function () {
    $this->get($this->url)
        ->assertRedirect(route('login'));

    $this->post($this->url, [
        'contenido' => 'Mensaje no autorizado',
    ])->assertRedirect(route('login'));
});

test('las ofertas no seleccionadas no tienen chat', function (string $estado) {
    $this->colaboracion->update([
        'estado' => $estado,
        'aceptada_en' => null,
    ]);

    $this->actingAs($this->colaborador)
        ->get($this->url)
        ->assertForbidden();

    $this->post($this->url, [
        'contenido' => 'Mensaje no autorizado',
    ])->assertForbidden();

    $this->assertDatabaseCount('mensajes_colaboracion', 0);
})->with([
    'pendiente',
    'rechazada',
]);

test('las conversaciones finalizadas son de solo lectura', function (
    string $estadoColaboracion,
    string $estadoSolicitud
) {
    MensajeColaboracion::query()->create([
        'colaboracion_id' => $this->colaboracion->id,
        'remitente_id' => $this->solicitante->id,
        'contenido' => 'Mensaje del historial',
    ]);

    $this->colaboracion->update([
        'estado' => $estadoColaboracion,
    ]);

    $this->solicitud->update([
        'estado' => $estadoSolicitud,
    ]);

    foreach ([$this->solicitante, $this->colaborador] as $usuario) {
        $this->actingAs($usuario)
            ->get($this->url)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('puede_enviar', false)
                ->has('mensajes.data', 1)
            );

        $this->from($this->url)
            ->post($this->url, [
                'contenido' => 'No debería guardarse',
            ])
            ->assertSessionHasErrors('contenido');
    }

    $this->assertDatabaseCount('mensajes_colaboracion', 1);
})->with([
    'completada' => ['completada', 'completada'],
    'confirmada' => ['confirmada', 'confirmada'],
    'cancelada' => ['cancelada', 'activa'],
]);

test('los mensajes deben contener texto valido', function ($contenido) {
    $this->actingAs($this->solicitante)
        ->from($this->url)
        ->post($this->url, [
            'contenido' => $contenido,
        ])
        ->assertSessionHasErrors('contenido');

    $this->assertDatabaseCount('mensajes_colaboracion', 0);
})->with([
    'nulo' => [null],
    'vacio' => [''],
    'espacios' => ['    '],
    'demasiado largo' => [str_repeat('a', 1001)],
    'formato invalido' => [['mensaje']],
]);

test('no se puede suplantar al remitente', function () {
    $this->actingAs($this->solicitante)
        ->post($this->url, [
            'contenido' => 'Mensaje legítimo',
            'remitente_id' => $this->tercero->id,
        ])
        ->assertRedirect($this->url);

    $this->assertDatabaseHas('mensajes_colaboracion', [
        'remitente_id' => $this->solicitante->id,
        'contenido' => 'Mensaje legítimo',
    ]);

    $this->assertDatabaseMissing('mensajes_colaboracion', [
        'remitente_id' => $this->tercero->id,
    ]);
});

test('cada conversacion contiene solamente sus propios mensajes', function () {
    $otraColaboracion = Colaboracion::query()->create([
        'solicitud_id' => $this->solicitud->id,
        'colaborador_id' => $this->tercero->id,
        'estado' => 'cancelada',
        'aceptada_en' => now()->subHour(),
        'cancelada_en' => now(),
        'cancelada_por' => 'colaborador',
        'motivo_cancelacion' => 'No tengo disponibilidad.',
    ]);

    MensajeColaboracion::query()->create([
        'colaboracion_id' => $otraColaboracion->id,
        'remitente_id' => $this->tercero->id,
        'contenido' => 'Mensaje de otra conversación',
    ]);

    MensajeColaboracion::query()->create([
        'colaboracion_id' => $this->colaboracion->id,
        'remitente_id' => $this->colaborador->id,
        'contenido' => 'Mensaje correcto',
    ]);

    $this->actingAs($this->solicitante)
        ->get($this->url)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('mensajes.data', 1)
            ->where('mensajes.data.0.contenido', 'Mensaje correcto')
        );
});

test('el historial de mensajes utiliza paginacion', function () {
    for ($i = 1; $i <= 51; $i++) {
        MensajeColaboracion::query()->create([
            'colaboracion_id' => $this->colaboracion->id,
            'remitente_id' => $this->solicitante->id,
            'contenido' => "Mensaje {$i}",
        ]);
    }

    $this->actingAs($this->solicitante)
        ->get($this->url)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('mensajes.data', 50)
            ->where('mensajes.total', 51)
            ->where('mensajes.last_page', 2)
            ->where('mensajes.data.0.contenido', 'Mensaje 51')
        );

    $this->get($this->url.'?page=2')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('mensajes.data', 1)
            ->where('mensajes.data.0.contenido', 'Mensaje 1')
        );
});
