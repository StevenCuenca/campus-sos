<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('guests are redirected to the login page', function () {
    $this->get(route('dashboard'))
        ->assertRedirect(route('login'));
});

test('authenticated students can visit the dashboard', function () {
    $user = User::factory()->estudiante()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('estadisticas.total', 0)
            ->where('estadisticas.activas', 0)
            ->where('estadisticas.programadas', 0)
            ->where('estadisticas.expiradas', 0)
            ->where('estadisticas.en_proceso', 0)
            ->where('estadisticas.completadas', 0)
            ->where('estadisticas.confirmadas', 0)
            ->where('estadisticas.colaboraciones', 0)
            ->where('estadisticas.ayudas_confirmadas', 0)
            ->where('estadisticas.puntos', 0)
            ->has('recientes', 0)
        );
});

test('administrators are redirected to the admin dashboard', function () {
    $admin = User::factory()->administrador()->create();

    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertRedirect(route('admin.dashboard'));
});

test('students cannot access the admin dashboard', function () {
    $user = User::factory()->estudiante()->create();

    $this->actingAs($user)
        ->get(route('admin.dashboard'))
        ->assertForbidden();
});

test('administrators cannot access student functionalities', function () {
    $admin = User::factory()->administrador()->create();

    $this->actingAs($admin);

    $this->get(route('solicitudes.index'))
        ->assertForbidden();

    $this->get(route('solicitudes.create'))
        ->assertForbidden();

    $this->get(route('solicitudes.explorar'))
        ->assertForbidden();

    $this->get(route('colaboraciones.index'))
        ->assertForbidden();

    $this->get(route('ranking'))
        ->assertForbidden();
});

test('guests cannot access student functionalities', function () {
    $this->get(route('solicitudes.index'))
        ->assertRedirect(route('login'));

    $this->get(route('solicitudes.explorar'))
        ->assertRedirect(route('login'));

    $this->get(route('colaboraciones.index'))
        ->assertRedirect(route('login'));

    $this->get(route('ranking'))
        ->assertRedirect(route('login'));
});
