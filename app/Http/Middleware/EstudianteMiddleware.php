<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EstudianteMiddleware
{
    public function handle(
        Request $request,
        Closure $next
    ): Response {
        abort_unless(
            $request->user()?->role === 'estudiante',
            403,
            'Esta funcionalidad es exclusiva para estudiantes.'
        );

        return $next($request);
    }
}
