<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\ProfileDeleteRequest;
use App\Http\Requests\Settings\ProfileUpdateRequest;
use App\Models\Colaboracion;
use App\Models\Solicitud;
use App\Models\User;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    public function edit(Request $request): Response
    {
        return Inertia::render('settings/Profile', [
            'mustVerifyEmail' => $request->user() instanceof MustVerifyEmail,
            'status' => $request->session()->get('status'),
        ]);
    }

    public function update(
        ProfileUpdateRequest $request
    ): RedirectResponse {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Profile updated.'),
        ]);

        return to_route('profile.edit');
    }

    public function destroy(
        ProfileDeleteRequest $request
    ): RedirectResponse {
        $usuarioId = $request->user()->id;

        DB::transaction(function () use ($usuarioId) {
            $user = User::query()
                ->lockForUpdate()
                ->findOrFail($usuarioId);

            // Comprobar si el usuario ha ofrecido ayuda.
            $tieneColaboraciones = Colaboracion::query()
                ->where('colaborador_id', $user->id)
                ->exists();

            // Comprobar si sus solicitudes tienen historial protegido.
            $tieneSolicitudesProtegidas = Solicitud::query()
                ->where('user_id', $user->id)
                ->where(function ($query) {
                    $query->whereIn('estado', [
                        'en_proceso',
                        'completada',
                        'confirmada',
                    ])->orWhereHas(
                        'colaboraciones',
                        function ($colaboraciones) {
                            $colaboraciones->whereIn('estado', [
                                'aceptada',
                                'en_proceso',
                                'completada',
                                'confirmada',
                                'cancelada',
                            ]);
                        }
                    );
                })
                ->exists();

            if (
                $tieneColaboraciones ||
                $tieneSolicitudesProtegidas
            ) {
                throw ValidationException::withMessages([
                    'password' => 'No puedes eliminar tu cuenta porque tienes un historial de colaboraciones en CampusSOS. Contacta con un administrador.',
                ]);
            }

            $user->delete();
        });

        Auth::logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
