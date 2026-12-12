<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Las pantallas de administracion (usuarios y escrituras de productos, categorias e inventario) son solo para el rol Administrator.
 * El gateway tambien lo exige (403); esto evita mostrar pantallas que fallarian.
 */
class EnsureAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (session('user.role') !== 'Administrator') {
            return redirect()->route('dashboard')->with('error', 'Solo el rol Administrator puede acceder a esa sección.');
        }

        return $next($request);
    }
}
