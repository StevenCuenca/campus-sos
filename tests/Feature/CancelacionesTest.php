<?php

use App\Models\Colaboracion;
use App\Models\Solicitud;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->solicitante = User::factory()->estudiante()->create();

    $this->colaborador = User::factory()->estudiante()->create();

    $this->tercero = User::factory()->estudiante()->create();

    $this->solicitud = $this->solicitante->solicitudes()->create([
        'titulo' => 'Necesito ayuda con programación',
        'descripcion' => 'Necesito resolver un ejercicio de Java.',
        'categoria' => 'Tecnología',
        'ubicacion' => 'Biblioteca',
        'urgencia' => 'media',
        'estado' => 'en_proceso',
        'inicia_en' => now()->subHour(),
        'expira_en' => now()->addDay(),
    ]);

    $this->colaboracion = $this->solicitud->colaboraciones()->create([
        'colaborador_id' => $this->colaborador->id,
        'estado' => 'aceptada',
        'mensaje' => 'Puedo ayudarte con el ejercicio.',
        'aceptada_en' => now(),
    ]);

    $this->motivo = 'Tengo un imprevisto académico y no puedo continuar.';
});

test('el solicitante puede cancelar una colaboracion aceptada', function () {
    $this->actingAs($this->solicitante)
        ->patch(
            route('colaboraciones.cancelar', $this->colaboracion),
            ['motivo_cancelacion' => $this->motivo]
        )
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $this->colaboracion->refresh();
    $this->solicitud->refresh();

    expect($this->colaboracion->estado)->toBe('cancelada')
        ->and($this->colaboracion->motivo_cancelacion)->toBe($this->motivo)
        ->and($this->colaboracion->cancelada_por)->toBe('solicitante')
        ->and($this->colaboracion->cancelada_en)->not->toBeNull()
        ->and($this->colaboracion->confirmada_en)->toBeNull()
        ->and($this->solicitud->estado)->toBe('activa');

    expect($this->colaborador->notifications()->count())->toBe(1)
        ->and($this->solicitante->notifications()->count())->toBe(0);

    $notificacion = $this->colaborador->notifications()->first();

    expect($notificacion->data['tipo'])
        ->toBe('cancelada_por_solicitante')
        ->and($notificacion->data['url'])
        ->toBe('/colaboraciones');
});

test('el colaborador puede cancelar una colaboracion aceptada', function () {
    $this->actingAs($this->colaborador)
        ->patch(
            route('colaboraciones.cancelar', $this->colaboracion),
            ['motivo_cancelacion' => $this->motivo]
        )
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $this->colaboracion->refresh();

    expect($this->colaboracion->estado)->toBe('cancelada')
        ->and($this->colaboracion->cancelada_por)->toBe('colaborador')
        ->and($this->colaboracion->motivo_cancelacion)->toBe($this->motivo)
        ->and($this->solicitud->fresh()->estado)->toBe('activa');

    expect($this->solicitante->notifications()->count())->toBe(1)
        ->and($this->colaborador->notifications()->count())->toBe(0);

    $notificacion = $this->solicitante->notifications()->first();

    expect($notificacion->data['tipo'])
        ->toBe('cancelada_por_colaborador')
        ->and($notificacion->data['url'])
        ->toBe('/solicitudes');
});

test('un tercero no puede cancelar una colaboracion ajena', function () {
    $this->actingAs($this->tercero)
        ->patch(
            route('colaboraciones.cancelar', $this->colaboracion),
            ['motivo_cancelacion' => $this->motivo]
        )
        ->assertForbidden();

    expect($this->colaboracion->fresh()->estado)->toBe('aceptada')
        ->and($this->solicitud->fresh()->estado)->toBe('en_proceso');

    $this->assertDatabaseCount('notifications', 0);
});

test('la cancelacion exige un motivo valido', function ($motivo) {
    $this->actingAs($this->solicitante)
        ->patch(
            route('colaboraciones.cancelar', $this->colaboracion),
            ['motivo_cancelacion' => $motivo]
        )
        ->assertSessionHasErrors('motivo_cancelacion');

    expect($this->colaboracion->fresh()->estado)->toBe('aceptada')
        ->and($this->solicitud->fresh()->estado)->toBe('en_proceso');

    $this->assertDatabaseCount('notifications', 0);
})->with([
    'motivo nulo' => [null],
    'motivo vacio' => [''],
    'motivo corto' => ['No puedo'],
    'motivo demasiado largo' => [str_repeat('a', 1001)],
]);

test('no se pueden cancelar colaboraciones en estados invalidos', function ($estado) {
    $this->colaboracion->update([
        'estado' => $estado,
    ]);

    $this->actingAs($this->solicitante)
        ->patch(
            route('colaboraciones.cancelar', $this->colaboracion),
            ['motivo_cancelacion' => $this->motivo]
        )
        ->assertSessionHasErrors('colaboracion');

    expect($this->colaboracion->fresh()->estado)->toBe($estado);

    $this->assertDatabaseCount('notifications', 0);
})->with([
    'pendiente',
    'rechazada',
    'completada',
    'confirmada',
    'cancelada',
]);

test('una colaboracion no puede cancelarse dos veces', function () {
    $this->actingAs($this->solicitante)
        ->patch(
            route('colaboraciones.cancelar', $this->colaboracion),
            ['motivo_cancelacion' => $this->motivo]
        )
        ->assertSessionHasNoErrors();

    $this->actingAs($this->colaborador)
        ->patch(
            route('colaboraciones.cancelar', $this->colaboracion),
            ['motivo_cancelacion' => 'Este es un segundo motivo de cancelación.']
        )
        ->assertSessionHasErrors('colaboracion');

    expect($this->colaboracion->fresh()->motivo_cancelacion)
        ->toBe($this->motivo)
        ->and($this->colaboracion->fresh()->cancelada_por)
        ->toBe('solicitante');

    $this->assertDatabaseCount('notifications', 1);
});

test('un sos vigente vuelve a recibir ofertas despues de cancelar', function () {
    $otroEstudiante = User::factory()->estudiante()->create();

    $ofertaRechazada = $this->solicitud->colaboraciones()->create([
        'colaborador_id' => $otroEstudiante->id,
        'estado' => 'rechazada',
    ]);

    $this->actingAs($this->solicitante)
        ->patch(
            route('colaboraciones.cancelar', $this->colaboracion),
            ['motivo_cancelacion' => $this->motivo]
        )
        ->assertSessionHasNoErrors();

    expect($ofertaRechazada->fresh()->estado)->toBe('rechazada');

    $this->actingAs($this->tercero)
        ->get(route('solicitudes.explorar'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Solicitudes/Explorar')
            ->has('solicitudes', 1)
            ->where('solicitudes.0.id', $this->solicitud->id)
        );

    $this->actingAs($this->tercero)
        ->post(
            route('colaboraciones.store', $this->solicitud),
            ['mensaje' => 'Estoy disponible para ayudarte.']
        )
        ->assertSessionHasNoErrors();

    $nuevaOferta = Colaboracion::query()
        ->where('solicitud_id', $this->solicitud->id)
        ->where('colaborador_id', $this->tercero->id)
        ->firstOrFail();

    $this->actingAs($this->solicitante)
        ->patch(route('colaboraciones.aceptar', $nuevaOferta))
        ->assertSessionHasNoErrors();

    expect($nuevaOferta->fresh()->estado)->toBe('aceptada')
        ->and($this->solicitud->fresh()->estado)->toBe('en_proceso')
        ->and($this->colaboracion->fresh()->estado)->toBe('cancelada');
});

test('un sos expirado no vuelve a estar disponible al cancelar', function () {
    $this->solicitud->update([
        'inicia_en' => now()->subDays(2),
        'expira_en' => now()->subDay(),
    ]);

    $this->actingAs($this->colaborador)
        ->patch(
            route('colaboraciones.cancelar', $this->colaboracion),
            ['motivo_cancelacion' => $this->motivo]
        )
        ->assertSessionHasNoErrors();

    expect($this->solicitud->fresh()->estadoTemporal())->toBe('expirada');

    $this->actingAs($this->tercero)
        ->get(route('solicitudes.explorar'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Solicitudes/Explorar')
            ->has('solicitudes', 0)
        );

    $this->actingAs($this->tercero)
        ->post(
            route('colaboraciones.store', $this->solicitud),
            ['mensaje' => 'Puedo ayudarte.']
        )
        ->assertSessionHasErrors('mensaje');
});

test('una colaboracion cancelada no puede completarse ni confirmarse', function () {
    $this->actingAs($this->solicitante)
        ->patch(
            route('colaboraciones.cancelar', $this->colaboracion),
            ['motivo_cancelacion' => $this->motivo]
        )
        ->assertSessionHasNoErrors();

    $this->actingAs($this->colaborador)
        ->patch(route('colaboraciones.completar', $this->colaboracion))
        ->assertSessionHasErrors('colaboracion');

    $this->actingAs($this->solicitante)
        ->patch(route('colaboraciones.confirmar', $this->colaboracion))
        ->assertSessionHasErrors('colaboracion');

    expect($this->colaboracion->fresh()->estado)->toBe('cancelada')
        ->and($this->colaboracion->fresh()->confirmada_en)->toBeNull();
});

test('una colaboracion cancelada no genera puntos', function () {
    $this->actingAs($this->solicitante)
        ->patch(
            route('colaboraciones.cancelar', $this->colaboracion),
            ['motivo_cancelacion' => $this->motivo]
        )
        ->assertSessionHasNoErrors();

    $this->actingAs($this->colaborador)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('estadisticas.puntos', 0)
            ->where('estadisticas.ayudas_confirmadas', 0)
        );
});

test('una solicitud con historial de cancelacion no puede eliminarse', function () {
    $this->actingAs($this->solicitante)
        ->patch(
            route('colaboraciones.cancelar', $this->colaboracion),
            ['motivo_cancelacion' => $this->motivo]
        )
        ->assertSessionHasNoErrors();

    $this->actingAs($this->solicitante)
        ->delete(route('solicitudes.destroy', $this->solicitud))
        ->assertForbidden();

    $this->assertDatabaseHas('solicitudes', [
        'id' => $this->solicitud->id,
    ]);

    $this->assertDatabaseHas('colaboracions', [
        'id' => $this->colaboracion->id,
        'estado' => 'cancelada',
    ]);
});

test('los participantes no pueden eliminar su cuenta con historial cancelado', function () {
    $this->actingAs($this->solicitante)
        ->patch(
            route('colaboraciones.cancelar', $this->colaboracion),
            ['motivo_cancelacion' => $this->motivo]
        )
        ->assertSessionHasNoErrors();

    $this->actingAs($this->solicitante)
        ->delete(route('profile.destroy'), [
            'password' => 'password',
        ])
        ->assertSessionHasErrors('password');

    $this->actingAs($this->colaborador)
        ->delete(route('profile.destroy'), [
            'password' => 'password',
        ])
        ->assertSessionHasErrors('password');

    $this->assertDatabaseHas('users', [
        'id' => $this->solicitante->id,
    ]);

    $this->assertDatabaseHas('users', [
        'id' => $this->colaborador->id,
    ]);

    $this->assertDatabaseHas('colaboracions', [
        'id' => $this->colaboracion->id,
        'estado' => 'cancelada',
    ]);
});

test('invitados y administradores no pueden cancelar colaboraciones', function () {
    $administrador = User::factory()->administrador()->create();

    $this->patch(
        route('colaboraciones.cancelar', $this->colaboracion),
        ['motivo_cancelacion' => $this->motivo]
    )->assertRedirect(route('login'));

    $this->actingAs($administrador)
        ->patch(
            route('colaboraciones.cancelar', $this->colaboracion),
            ['motivo_cancelacion' => $this->motivo]
        )
        ->assertForbidden();

    expect($this->colaboracion->fresh()->estado)->toBe('aceptada');

    $this->assertDatabaseCount('notifications', 0);
});

test('un estudiante que cancelo no puede volver a ofrecer ayuda al mismo sos', function () {
    $this->actingAs($this->colaborador)
        ->patch(
            route('colaboraciones.cancelar', $this->colaboracion),
            ['motivo_cancelacion' => $this->motivo]
        )
        ->assertSessionHasNoErrors();

    $this->actingAs($this->colaborador)
        ->post(
            route('colaboraciones.store', $this->solicitud),
            ['mensaje' => 'Quiero volver a ofrecer ayuda.']
        )
        ->assertSessionHasErrors('mensaje');

    expect($this->solicitud->colaboraciones()->count())->toBe(1);
});
