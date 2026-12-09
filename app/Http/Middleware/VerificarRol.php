<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Solo deja pasar a los roles indicados. Uso en rutas: ->middleware('rol:ADMINISTRADOR,ALMACEN')
 */
class VerificarRol
{
    public function handle(Request $request, Closure $next, ...$roles)
    {
        $user = $request->user();

        if (!$user || !in_array($user->rol, $roles, true)) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['msg' => 'No tiene permiso para esta opción.'], 403);
            }
            abort(403, 'No tiene permiso para esta opción.');
        }

        return $next($request);
    }
}
