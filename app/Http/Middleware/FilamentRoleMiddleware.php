<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class FilamentRoleMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user) {
            return redirect()->route('filament.admin.auth.login');
        }

        // Bloquear usuarios sin rol asignado
        if ($user->getRoleNames()->isEmpty()) {
            abort(403, 'Sin rol asignado. Contacta al administrador.');
        }

        return $next($request);
    }
}